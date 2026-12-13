<?php
namespace App\Controllers\User;

use App\Core\Auth;
use App\Services\Playlists;
use App\Services\Progress;
use App\Services\StoryRequests;

/**
 * 홈(2026-12 개편, 크림 톤 시안).
 * 위에서 "누가 책을 읽어주면 좋겠어?"로 가족 목소리를 고르면 그 목소리의 이어 듣기와 완성 동화가 바뀐다.
 * 그 아래는 바로가기, 만드는 중인 요청, 플레이리스트, 이번 주 기록, 아이가 물어본 말.
 */
class HomeController
{
    /** 목소리마다 홈에 보여 줄 완성 동화 수 */
    const STORIES_PER_VOICE = 2;

    public function index(): string
    {
        $user = require_user();
        $child = Auth::child();
        if ($child === null) {
            redirect('/onboarding');
        }
        $userId = (int) $user['id'];
        $scope = Progress::currentScope();

        $level = Progress::levelFor($scope);
        $week = self::weekSummary($scope);

        // 가족 목소리와 목소리별 완성 동화, 이어 듣기
        $voices = db_all(
            'SELECT id, label, icon, status, provider_voice_id, provider_released_at FROM voice_profiles
             WHERE user_id = ? AND deleted_at IS NULL ORDER BY id',
            [$userId]
        );
        $resume = Progress::resumeStates($scope, false);
        $audios = self::readyAudios($userId);
        $resumeOrder = array_keys($resume); // 최근 순서
        $selected = null;
        foreach ($voices as &$v) {
            $vid = (int) $v['id'];
            $v['ready'] = self::isReady($v);
            $v['status_text'] = $v['ready'] ? '' : self::voiceStatusText((string) $v['status']);
            $v['initial'] = mb_substr(trim((string) $v['label']), 0, 1, 'UTF-8');
            $stories = isset($audios[$vid]) ? $audios[$vid] : [];
            $v['story_count'] = count($stories);
            $v['hero'] = self::heroFor($vid, $stories, $resume);
            $v['stories'] = self::pickStories($stories, $v['hero'], $resume, $vid);
        }
        unset($v);

        // 처음 고를 목소리: 가장 최근에 듣던 목소리 → 완성 동화가 있는 목소리 → 준비된 목소리
        $readyIds = array_map(static function ($v) {
            return (int) $v['id'];
        }, array_filter($voices, static function ($v) {
            return $v['ready'];
        }));
        foreach ($resumeOrder as $sid) {
            $vp = $resume[$sid]['voice_profile_id'];
            if ($vp !== null && in_array($vp, $readyIds, true)) {
                $selected = $vp;
                break;
            }
        }
        if ($selected === null) {
            foreach ($voices as $v) {
                if ($v['ready'] && $v['story_count'] > 0) {
                    $selected = (int) $v['id'];
                    break;
                }
            }
        }
        if ($selected === null && $readyIds) {
            $selected = $readyIds[0];
        }

        $playlists = Playlists::forUser($userId);
        $maxVoices = (int) setting('voice.max_per_user', 5);

        return view('user/home', [
            'user' => $user,
            'child' => $child,
            'level' => $level,
            'week' => $week,
            'voices' => $voices,
            'selected' => $selected,
            'canAddVoice' => count($voices) < $maxVoices,
            'making' => self::openRequest($userId),
            'playlist' => $playlists ? $playlists[0] : null,
            'question' => self::latestQuestion($scope),
        ]);
    }

    /** 동화를 들려줄 수 있는 목소리인지(자리를 비운 목소리도 다시 만들 수 있으므로 준비됨) */
    private static function isReady(array $v): bool
    {
        if ((string) $v['status'] !== 'completed') {
            return false;
        }

        return ((string) $v['provider_voice_id'] !== '') || !empty($v['provider_released_at']);
    }

    /** 준비되지 않은 목소리 칸의 짧은 상태 문구 */
    public static function voiceStatusText(string $status): string
    {
        $map = [
            'processing' => '만드는 중',
            'cloning' => '만드는 중',
            'pending' => '확인 중',
            'rejected' => '다시 녹음',
            'draft' => '녹음 중',
            'failed' => '다시 시도',
            'completed' => '준비 중',
        ];

        return isset($map[$status]) ? $map[$status] : voice_status_label($status);
    }

    /**
     * 회원의 완성 동화(공개 중인 동화만). voice_profile_id => [동화 행...] (최근 완성 순)
     * 각 행: id, title, category, cover_image_path, updated_at, est_duration_sec, char_count, duration_ms
     */
    private static function readyAudios(int $userId): array
    {
        $rows = db_all(
            "SELECT sa.voice_profile_id, sa.duration_ms, s.id, s.title, s.category, s.cover_image_path, s.updated_at,
                    s.est_duration_sec, s.char_count
               FROM story_audios sa
               JOIN voice_profiles vp ON vp.id = sa.voice_profile_id AND vp.user_id = ? AND vp.deleted_at IS NULL
               JOIN stories s ON s.id = sa.story_id AND s.status = 'published' AND s.deleted_at IS NULL
              WHERE sa.status = 'completed' AND sa.file_path IS NOT NULL AND sa.file_path <> ''
              ORDER BY COALESCE(sa.generated_at, sa.updated_at) DESC, sa.id DESC",
            [$userId]
        );
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['voice_profile_id']][] = $r;
        }

        return $out;
    }

    /** 동화 한 편의 길이(초): 내 목소리 오디오 길이가 있으면 그것 */
    private static function lengthSec(array $story): int
    {
        $ms = isset($story['duration_ms']) ? (int) $story['duration_ms'] : 0;
        if ($ms > 0) {
            return (int) round($ms / 1000);
        }

        return Progress::durationSec($story);
    }

    /**
     * 큰 이어 듣기 카드. 이 목소리로 듣다 만 동화가 있으면 그 자리부터, 없으면 이 목소리의 가장 최근 완성 동화.
     * 반환: null 또는 ['story', 'resume'(bool), 'url', 'percent', 'left_label']
     */
    public static function heroFor(int $voiceId, array $stories, array $resume): ?array
    {
        $byId = [];
        foreach ($stories as $s) {
            $byId[(int) $s['id']] = $s;
        }
        foreach ($resume as $sid => $r) {
            if ($r['voice_profile_id'] !== $voiceId || !isset($byId[$sid])) {
                continue;
            }
            $s = $byId[$sid];
            $len = self::lengthSec($s);
            $pos = (int) round($r['position_ms'] / 1000);
            $percent = $len > 0 ? max(2, min(98, (int) round($pos * 100 / $len))) : 2;
            $left = $len > 0 ? max(0, $len - $pos) : 0;

            return [
                'story' => $s,
                'resume' => true,
                'url' => '/player/' . $sid . '?' . http_build_query(['voice' => $voiceId, 't' => (int) $r['position_ms'], 's' => (int) $r['sentence_seq']]),
                'percent' => $percent,
                'left_label' => $left > 0 ? Progress::durationLabel($left) . ' 남음' : '이어 듣기',
            ];
        }
        if (!$stories) {
            return null;
        }
        $s = $stories[0];
        $len = self::lengthSec($s);

        return [
            'story' => $s,
            'resume' => false,
            'url' => '/player/' . (int) $s['id'] . '?' . http_build_query(['voice' => $voiceId]),
            'percent' => 0,
            'left_label' => $len > 0 ? Progress::durationLabel($len) : '',
        ];
    }

    /** 목소리 칸 아래 동화 카드(이어 듣기 카드의 동화를 먼저) */
    private static function pickStories(array $stories, ?array $hero, array $resume, int $voiceId): array
    {
        $first = $hero ? (int) $hero['story']['id'] : 0;
        usort($stories, static function ($a, $b) use ($first) {
            return ((int) $b['id'] === $first) - ((int) $a['id'] === $first);
        });
        $out = [];
        foreach (array_slice($stories, 0, self::STORIES_PER_VOICE) as $s) {
            $sid = (int) $s['id'];
            $meta = [];
            if (!empty($s['category'])) {
                $meta[] = (string) $s['category'];
            }
            $label = Progress::durationLabel(self::lengthSec($s));
            if ($label !== '') {
                $meta[] = $label;
            }
            if (isset($resume[$sid]) && $resume[$sid]['voice_profile_id'] === $voiceId) {
                $meta[] = '듣는 중';
            }
            $s['meta'] = implode(' · ', $meta);
            $s['url'] = '/player/' . $sid . '?' . http_build_query(['voice' => $voiceId]);
            $out[] = $s;
        }

        return $out;
    }

    /** 확인 대기이거나 만드는 중인 요청 중 가장 최근 것과 그 수. 없으면 null */
    private static function openRequest(int $userId): ?array
    {
        $open = array_values(array_filter(StoryRequests::forUser($userId, 'making'), static function ($r) {
            return $r['state'] === 'requested' || $r['state'] === 'making';
        }));
        if (!$open) {
            return null;
        }
        $r = $open[0];

        return [
            'title' => (string) $r['story_title'],
            'voice' => (string) $r['voice_label'],
            'state' => $r['state'],
            'count' => count($open),
        ];
    }

    /** 이번 주(월~일) 읽은 동화 수, 들은 분, 물어본 질문 수 */
    public static function weekSummary(array $scope, ?\DateTimeImmutable $now = null): array
    {
        list($where, $params) = $scope;
        $start = Progress::weekStart($now ?: new \DateTimeImmutable('now'));
        $from = $start->format('Y-m-d H:i:s');
        $to = $start->modify('+7 days')->format('Y-m-d H:i:s');
        $ms = (int) db_value(
            "SELECT COALESCE(SUM(ps.listened_ms), 0) FROM play_sessions ps WHERE $where AND ps.started_at >= ? AND ps.started_at < ?",
            array_merge($params, [$from, $to])
        );
        $questions = (int) db_value(
            "SELECT COUNT(*) FROM interactions i JOIN play_sessions ps ON ps.id = i.play_session_id
             WHERE $where AND i.mode = 'answer' AND i.question_text IS NOT NULL AND i.question_text <> ''
               AND i.created_at >= ? AND i.created_at < ?",
            array_merge($params, [$from, $to])
        );

        return [
            'books' => Progress::booksBetween($scope, $from, $to),
            'minutes' => (int) round($ms / 60000),
            'questions' => $questions,
        ];
    }

    /** 가장 최근에 아이가 물어보고 답을 들은 말(답한 목소리 이름 포함). 없으면 null */
    private static function latestQuestion(array $scope): ?array
    {
        list($where, $params) = $scope;
        $row = db_one(
            "SELECT i.question_text, i.answer_text, i.created_at, s.title AS story_title, vp.label AS voice_label
               FROM interactions i
               JOIN play_sessions ps ON ps.id = i.play_session_id
               JOIN stories s ON s.id = ps.story_id
               LEFT JOIN voice_profiles vp ON vp.id = ps.voice_profile_id AND vp.deleted_at IS NULL
              WHERE $where AND i.mode = 'answer' AND i.question_text IS NOT NULL AND i.question_text <> ''
              ORDER BY i.id DESC LIMIT 1",
            $params
        );

        return $row ?: null;
    }
}
