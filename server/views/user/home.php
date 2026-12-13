<?php
/**
 * 홈(2026-12 개편, 크림 톤). 누가 책을 읽어 줄지 고르기, 이어 듣기, 바로가기, 만드는 중인 요청,
 * 고른 목소리의 완성 동화, 플레이리스트, 이번 주 기록, 아이가 물어본 말.
 * 목소리를 고르면 이어 듣기 카드와 동화 목록이 그 목소리 것으로 바뀐다(아래 스크립트).
 * @var array $child
 * @var array $level
 * @var array $week
 * @var array $voices
 * @var int|null $selected
 * @var bool $canAddVoice
 * @var array|null $making
 * @var array|null $playlist
 * @var array|null $question
 */
layout('user/layout', [
    'title' => '홈',
    'nav' => 'home',
    'header' => 'none',
    'navActiveClass' => 'hm-nav-active',
    'pageClass' => 'hm-page',
    'navClass' => 'bg-white dark:bg-surface',
    'mainClass' => 'pb-6',
]);
$readyVoices = array_values(array_filter($voices, static function ($v) {
    return $v['ready'];
}));
?>
<!-- 위: 로고, 누가 읽어 줄지 고르기 -->
<div class="hm-band rounded-b-[28px] px-5 pb-6 pt-2">
  <header class="flex items-center justify-between">
    <a href="<?= e(url('/home')) ?>" class="flex items-center gap-2.5" aria-label="르멤버 홈">
      <span class="hm-soft inline-flex h-10 w-10 items-center justify-center rounded-full text-xl" aria-hidden="true"><?= e(avatar_presets()[!empty($child['avatar']) && isset(avatar_presets()[$child['avatar']]) ? $child['avatar'] : 'bear']['emoji']) ?></span>
      <span class="hm-acc text-[20px] font-extrabold leading-7"><?= e(setting('app.brand', '르멤버')) ?></span>
    </a>
    <a href="<?= e(url('/settings')) ?>" class="hm-acc material-symbols-outlined rounded-full p-2.5 active:scale-95" aria-label="설정">tune</a>
  </header>
  <div class="mt-3 space-y-1">
    <p class="hm-acc text-[14px] font-bold">안녕, <?= e($child['name']) ?>!</p>
    <h1 class="text-[25px] font-extrabold leading-[33px] tracking-[-0.02em]">누가 책을 읽어주면 좋겠어?</h1>
  </div>
  <div class="no-scrollbar -mx-5 mt-4 flex gap-2.5 overflow-x-auto px-5" role="group" aria-label="읽어 줄 사람 고르기">
    <?php foreach ($voices as $v): $vid = (int) $v['id']; ?>
      <?php if ($v['ready']): ?>
      <button type="button" data-home-voice="<?= $vid ?>" aria-pressed="<?= $vid === $selected ? 'true' : 'false' ?>" class="hm-chip flex w-[74px] shrink-0 flex-col items-center gap-1.5 rounded-[20px] py-2.5">
        <span class="hm-mint flex h-[52px] w-[52px] items-center justify-center rounded-full text-[19px] font-extrabold"><?= e($v['initial']) ?></span>
        <span class="max-w-full truncate px-1 text-[13px] font-bold"><?= e($v['label']) ?></span>
      </button>
      <?php else: ?>
      <a href="<?= e(url('/voice-lab/' . $vid)) ?>" class="hm-chip flex w-[74px] shrink-0 flex-col items-center gap-1.5 rounded-[20px] py-2.5 opacity-80">
        <span class="hm-mist flex h-[52px] w-[52px] items-center justify-center rounded-full text-[19px] font-extrabold"><?= e($v['initial']) ?></span>
        <span class="max-w-full truncate px-1 text-[13px] font-bold"><?= e($v['label']) ?></span>
        <span class="hm-muted -mt-1 text-[11px] font-semibold"><?= e($v['status_text']) ?></span>
      </a>
      <?php endif; ?>
    <?php endforeach; ?>
    <?php if ($canAddVoice): ?>
    <a href="<?= e(url('/voice-lab/new')) ?>" class="hm-dash hm-acc flex w-[74px] shrink-0 flex-col items-center gap-1.5 rounded-[20px] py-2.5 text-[13px] font-bold">
      <span class="flex h-[52px] w-[52px] items-center justify-center rounded-full bg-white dark:bg-transparent"><span class="material-symbols-outlined">add</span></span>
      녹음
    </a>
    <?php endif; ?>
  </div>
</div>

<div class="space-y-6 px-5 pt-5">

<?php if (!$readyVoices): ?>
  <!-- 준비된 목소리가 없을 때 -->
  <a href="<?= e(url($voices ? '/voice-lab' : '/voice-lab/new')) ?>" class="hm-hero bento-card flex items-center gap-4 rounded-3xl p-5 shadow-lg">
    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/15"><span class="material-symbols-outlined text-3xl">mic</span></span>
    <span class="flex-1 space-y-1">
      <span class="block text-[17px] font-extrabold leading-6"><?= $voices ? '목소리를 만들고 있어요' : '가족 목소리를 녹음해 보세요' ?></span>
      <span class="hm-hero-sub block text-[13px]"><?= $voices ? '준비되면 그 목소리로 동화를 읽어 줘요.' : '엄마, 아빠 목소리로 동화를 읽어 줘요.' ?></span>
    </span>
  </a>
<?php endif; ?>

<?php foreach ($readyVoices as $v): $vid = (int) $v['id']; $h = $v['hero']; ?>
  <!-- <?= e($v['label']) ?> 이어 듣기 -->
  <div data-home-panel="<?= $vid ?>"<?= $vid === $selected ? '' : ' hidden' ?>>
  <?php if ($h): ?>
    <a href="<?= e(url($h['url'])) ?>" class="hm-hero bento-card flex flex-col gap-4 rounded-3xl p-[18px] shadow-[0_16px_32px_rgba(7,30,39,0.18)]">
      <span class="flex items-center gap-4">
        <img src="<?= e(cover_url($h['story'])) ?>" alt="" class="h-[122px] w-[92px] shrink-0 rounded-[14px] bg-white/10 object-cover">
        <span class="flex min-w-0 flex-col gap-1.5">
          <span class="self-start rounded-full bg-white/20 px-2.5 py-1 text-[12px] font-bold"><?= $h['resume'] ? '이어 듣기' : '새로 듣기' ?></span>
          <span class="text-[18px] font-extrabold leading-[25px]"><?= e($h['story']['title']) ?></span>
          <span class="hm-hero-sub text-[13px]"><?= e($v['label']) ?> 목소리<?= $h['left_label'] !== '' ? ' · ' . e($h['left_label']) : '' ?></span>
        </span>
      </span>
      <span class="flex items-center gap-3.5">
        <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-white/25"><span class="hm-bar block h-full rounded-full" style="width: <?= (int) $h['percent'] ?>%"></span></span>
        <span class="hm-hero-play flex h-[52px] w-[52px] shrink-0 items-center justify-center rounded-full" aria-hidden="true"><span class="material-symbols-outlined icon-fill text-[28px]">play_arrow</span></span>
      </span>
    </a>
  <?php else: ?>
    <a href="<?= e(url('/stories')) ?>" class="hm-hero bento-card flex items-center gap-4 rounded-3xl p-5 shadow-lg">
      <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/15"><span class="material-symbols-outlined text-3xl">auto_stories</span></span>
      <span class="flex-1 space-y-1">
        <span class="block text-[17px] font-extrabold leading-6"><?= e($v['label']) ?> 목소리로 첫 동화를 만들어 보세요</span>
        <span class="hm-hero-sub block text-[13px]">동화책장에서 고르면 만들어 드려요.</span>
      </span>
    </a>
  <?php endif; ?>
  </div>
<?php endforeach; ?>

  <!-- 바로가기 -->
  <nav class="grid grid-cols-4 gap-2.5" aria-label="바로가기">
    <?php foreach ([
        ['/stories', 'auto_stories', '동화 고르기', 'hm-soft'],
        [$playlist ? '/playlists/' . (int) $playlist['id'] . '/play' : '/playlists', 'shuffle', '랜덤 재생', 'hm-butter'],
        ['/voice-lab/new', 'mic', '목소리 녹음', 'hm-mint'],
        ['/report', 'bar_chart', '성장 리포트', 'hm-mist'],
    ] as $q): ?>
    <a href="<?= e(url($q[0])) ?>" class="flex flex-col items-center gap-2 text-[12px] font-bold">
      <span class="<?= $q[3] ?> flex h-14 w-14 items-center justify-center rounded-[18px] transition-transform active:scale-95"><span class="material-symbols-outlined"><?= $q[1] ?></span></span>
      <span class="hm-muted"><?= $q[2] ?></span>
    </a>
    <?php endforeach; ?>
  </nav>

  <?php if ($making): ?>
  <!-- 만드는 중인 동화 -->
  <a href="<?= e(url('/library?tab=making')) ?>" class="hm-card flex items-center gap-3 rounded-[18px] px-4 py-3.5">
    <span class="hm-soft flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"><span class="material-symbols-outlined text-[20px]">schedule</span></span>
    <span class="flex min-w-0 flex-1 flex-col gap-0.5">
      <span class="text-[14px] font-bold"><?= e($making['voice']) ?> 목소리로 <?= $making['state'] === 'requested' ? '만들 준비 중' : '만드는 중' ?><?= $making['count'] > 1 ? ' 외 ' . ((int) $making['count'] - 1) . '편' : '' ?></span>
      <span class="hm-muted truncate text-[12px]"><?= e($making['title']) ?> · 다 되면 알려 드려요</span>
    </span>
    <span class="hm-acc material-symbols-outlined text-[20px]">chevron_right</span>
  </a>
  <?php endif; ?>

<?php foreach ($readyVoices as $v): $vid = (int) $v['id']; ?>
  <!-- <?= e($v['label']) ?> 목소리 동화 -->
  <section class="space-y-3.5" data-home-panel="<?= $vid ?>"<?= $vid === $selected ? '' : ' hidden' ?>>
    <div class="flex items-baseline justify-between">
      <h2 class="text-[19px] font-extrabold"><?= e($v['label']) ?><?= e(josa_ga($v['label'])) ?> 읽어 주는 동화<?= $v['story_count'] > 0 ? ' ' . (int) $v['story_count'] . '편' : '' ?></h2>
      <a href="<?= e(url('/library?tab=done')) ?>" class="hm-acc text-[13px] font-bold">내 동화</a>
    </div>
    <?php if ($v['stories']): ?>
    <div class="grid grid-cols-2 gap-3">
      <?php foreach ($v['stories'] as $s): ?>
      <a href="<?= e(url($s['url'])) ?>" class="bento-card flex min-w-0 flex-col gap-2">
        <span class="relative block">
          <img src="<?= e(cover_url($s)) ?>" alt="" loading="lazy" class="block h-[200px] w-full rounded-[18px] object-cover">
          <span class="hm-acc absolute bottom-2.5 right-2.5 flex h-10 w-10 items-center justify-center rounded-full bg-white shadow-sm dark:text-[rgb(30_51_60)]" aria-hidden="true"><span class="material-symbols-outlined icon-fill">play_arrow</span></span>
        </span>
        <span class="text-[14px] font-bold leading-[19px]"><?= e($s['title']) ?></span>
        <?php if ($s['meta'] !== ''): ?><span class="hm-muted text-[12px]"><?= e($s['meta']) ?></span><?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <a href="<?= e(url('/stories')) ?>" class="hm-card flex items-center gap-3 rounded-[18px] px-4 py-3.5" style="border-style: dashed; border-width: 1.5px; border-color: rgb(var(--h-dash))">
      <span class="hm-bg-acc flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"><span class="material-symbols-outlined text-[20px]">add</span></span>
      <span class="flex flex-1 flex-col gap-0.5">
        <span class="text-[14px] font-bold"><?= e($v['label']) ?> 목소리로 새 동화 만들기</span>
        <span class="hm-muted text-[12px]">동화책장에서 고르면 만들어 드려요</span>
      </span>
      <span class="hm-acc material-symbols-outlined text-[20px]">chevron_right</span>
    </a>
  </section>
<?php endforeach; ?>

  <!-- 플레이리스트 -->
  <section class="space-y-3.5">
    <div class="flex items-baseline justify-between">
      <h2 class="text-[19px] font-extrabold">플레이리스트</h2>
      <a href="<?= e(url('/playlists')) ?>" class="hm-acc text-[13px] font-bold">전체보기</a>
    </div>
    <?php if ($playlist): $pid = (int) $playlist['id'];
        $covers = array_slice(\App\Services\Playlists::items($pid), 0, 2);
        $mode = [(int) $playlist['count'] . '편'];
        if (!empty($playlist['shuffle'])) { $mode[] = '랜덤'; }
        if ((string) $playlist['repeat_mode'] === 'all') { $mode[] = '반복'; } elseif ((string) $playlist['repeat_mode'] === 'one') { $mode[] = '한 편 반복'; } else { $mode[] = '순서대로'; }
    ?>
    <div class="hm-card flex items-center gap-3.5 rounded-[20px] p-3.5">
      <a href="<?= e(url('/playlists/' . $pid)) ?>" class="flex min-w-0 flex-1 items-center gap-3.5">
        <span class="flex shrink-0">
          <?php if ($covers): foreach ($covers as $i => $c): ?>
          <img src="<?= e(cover_url(['id' => $c['story_id'], 'cover_image_path' => $c['cover_image_path'], 'updated_at' => $c['updated_at']])) ?>" alt="" class="h-16 w-12 rounded-[10px] object-cover<?= $i > 0 ? ' -ml-6 border-2 border-white' : '' ?>">
          <?php endforeach; else: ?>
          <span class="hm-soft flex h-16 w-12 items-center justify-center rounded-[10px]"><span class="material-symbols-outlined">queue_music</span></span>
          <?php endif; ?>
        </span>
        <span class="flex min-w-0 flex-col gap-1">
          <span class="truncate text-[15px] font-extrabold"><?= e($playlist['name']) ?></span>
          <span class="hm-muted text-[12px]"><?= e(implode(' · ', $mode)) ?></span>
        </span>
      </a>
      <?php if ((int) $playlist['playable'] > 0): ?>
      <a href="<?= e(url('/playlists/' . $pid . '/play')) ?>" class="hm-bg-acc flex h-11 w-11 shrink-0 items-center justify-center rounded-full" aria-label="<?= e($playlist['name']) ?> 재생"><span class="material-symbols-outlined icon-fill">play_arrow</span></a>
      <?php endif; ?>
    </div>
    <?php else: ?>
    <a href="<?= e(url('/playlists')) ?>" class="hm-card flex items-center gap-3 rounded-[20px] p-4">
      <span class="hm-soft flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"><span class="material-symbols-outlined">queue_music</span></span>
      <span class="flex-1 space-y-0.5">
        <span class="block text-[14px] font-bold">플레이리스트를 만들어 보세요</span>
        <span class="hm-muted block text-[12px]">완성된 동화를 담아 반복, 랜덤으로 들을 수 있어요</span>
      </span>
    </a>
    <?php endif; ?>
  </section>

  <!-- 이번 주 기록 -->
  <section class="space-y-3.5">
    <div class="flex items-baseline justify-between">
      <h2 class="text-[19px] font-extrabold">이번 주 <?= e($child['name']) ?> 기록</h2>
      <a href="<?= e(url('/report')) ?>" class="hm-acc text-[13px] font-bold">리포트</a>
    </div>
    <div class="grid grid-cols-3 gap-2.5">
      <?php foreach ([['읽은 동화', (int) $week['books'] . '편'], ['들은 시간', (int) $week['minutes'] . '분'], ['물어본 질문', (int) $week['questions'] . '개']] as $st): ?>
      <div class="hm-card flex flex-col gap-1 rounded-[18px] px-3 py-3.5">
        <span class="hm-muted text-[12px]"><?= $st[0] ?></span>
        <span class="hm-acc text-[22px] font-extrabold leading-7"><?= e($st[1]) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <a href="<?= e(url('/report')) ?>" class="hm-card block space-y-2.5 rounded-[18px] px-4 py-3.5" aria-label="학습 리포트 보기">
      <span class="flex justify-between text-[13px]">
        <span class="hm-acc font-bold">레벨 <?= (int) $level['level'] ?> <?= e($level['title']) ?></span>
        <span class="hm-muted"><?= e(fmt_number($level['into'])) ?> / <?= e(fmt_number($level['span'])) ?> XP</span>
      </span>
      <span class="hm-soft block h-2.5 overflow-hidden rounded-full" role="progressbar" aria-valuemin="0" aria-valuemax="<?= (int) $level['span'] ?>" aria-valuenow="<?= (int) $level['into'] ?>" aria-label="다음 레벨까지">
        <span class="hm-bg-acc block h-full rounded-full" style="width: <?= max(2, (int) $level['percent']) ?>%"></span>
      </span>
    </a>
  </section>

  <?php if ($question): ?>
  <!-- 아이가 물어본 말 -->
  <section class="space-y-3.5">
    <div class="flex items-baseline justify-between">
      <h2 class="text-[19px] font-extrabold"><?= e($child['name']) ?><?= e(josa_ga($child['name'])) ?> 물어본 말</h2>
      <a href="<?= e(url('/report')) ?>" class="hm-acc text-[13px] font-bold">더보기</a>
    </div>
    <div class="hm-card flex flex-col gap-3 rounded-[20px] p-4">
      <p class="hm-butter max-w-[80%] self-start rounded-[18px_18px_18px_4px] px-3.5 py-2.5 text-[14px] font-bold leading-5"><?= e($question['question_text']) ?></p>
      <?php if (trim((string) $question['answer_text']) !== ''): ?>
      <p class="hm-soft max-w-[85%] self-end rounded-[18px_18px_4px_18px] px-3.5 py-2.5 text-[14px] leading-5" style="color: rgb(var(--h-text))"><?= e($question['answer_text']) ?></p>
      <?php endif; ?>
      <span class="hm-muted text-[12px]"><?= e(time_ago($question['created_at'])) ?> · <?= e($question['story_title']) ?><?= !empty($question['voice_label']) ? ' · ' . e($question['voice_label']) . ' 목소리로 답함' : '' ?></span>
    </div>
  </section>
  <?php endif; ?>
</div>

<?php section('scripts'); ?>
<script>
(function () {
  // 읽어 줄 사람을 고르면 그 목소리의 이어 듣기와 동화 목록만 보인다. 고른 목소리는 이 기기에 기억한다.
  var chips = document.querySelectorAll('[data-home-voice]');
  if (!chips.length) return;
  function pick(id, remember) {
    var found = false;
    chips.forEach(function (c) { if (c.getAttribute('data-home-voice') === id) found = true; });
    if (!found) return;
    chips.forEach(function (c) { c.setAttribute('aria-pressed', c.getAttribute('data-home-voice') === id ? 'true' : 'false'); });
    document.querySelectorAll('[data-home-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-home-panel') !== id; });
    if (remember) { try { localStorage.setItem('rm-home-voice', id); } catch (e) {} }
  }
  chips.forEach(function (c) {
    c.addEventListener('click', function () { pick(c.getAttribute('data-home-voice'), true); });
  });
  try { var saved = localStorage.getItem('rm-home-voice'); if (saved) pick(saved, false); } catch (e) {}
})();
</script>
<?php endsection(); ?>
