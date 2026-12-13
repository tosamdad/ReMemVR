<?php
/** 홈 화면(2026-12 개편) 도우미 */

use App\Controllers\User\HomeController;

test('이름 뒤 조사: 받침이 있으면 이, 없으면 가', function () {
    assert_same('가', josa_ga('아빠'));
    assert_same('가', josa_ga('할머니'));
    assert_same('이', josa_ga('삼촌'));
    assert_same('이', josa_ga('아린'));
    assert_same('가', josa_ga('Mom'));
    assert_same('가', josa_ga(''));
});

test('이어 듣기 카드: 이 목소리로 듣다 만 동화를 남은 시간과 함께 고른다', function () {
    $stories = [
        ['id' => 3, 'title' => '셋', 'duration_ms' => 300000],
        ['id' => 5, 'title' => '다섯', 'duration_ms' => 240000],
    ];
    $resume = [
        5 => ['voice_profile_id' => 9, 'position_ms' => 60000, 'sentence_seq' => 4],
        3 => ['voice_profile_id' => 7, 'position_ms' => 120000, 'sentence_seq' => 8],
    ];
    $h = HomeController::heroFor(7, $stories, $resume);
    assert_same(3, (int) $h['story']['id']);
    assert_true($h['resume']);
    assert_same(40, $h['percent']);
    assert_same('3분 남음', $h['left_label']);
    assert_contains('voice=7', $h['url']);
    assert_contains('t=120000', $h['url']);
});

test('이어 듣기 카드: 듣다 만 동화가 없으면 가장 최근 완성 동화, 동화가 없으면 null', function () {
    $h = HomeController::heroFor(7, [['id' => 4, 'title' => '넷', 'duration_ms' => 180000]], []);
    assert_same(4, (int) $h['story']['id']);
    assert_true(!$h['resume']);
    assert_same('3분', $h['left_label']);
    assert_same(null, HomeController::heroFor(7, [], []));
});
