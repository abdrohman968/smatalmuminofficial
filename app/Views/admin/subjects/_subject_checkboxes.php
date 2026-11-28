<?php
/**
 * Daftar checkbox mapel yang dikelompokkan menurut kurikulum.
 *
 * @var array $subjects
 * @var array<int, int> $subjectCheckboxIds
 * @var string $subjectCheckboxClass
 */
$subjectCheckboxIds = array_map('intval', (array)($subjectCheckboxIds ?? []));
$subjectCheckboxClass = (string)($subjectCheckboxClass ?? '');
$subjectCheckboxPrinted = 0;

foreach (\App\Core\SubjectGroup::labels() as $subjectCheckboxGroupKey => $subjectCheckboxGroupLabel):
    $subjectCheckboxItems = array_values(array_filter(
        $subjects,
        static fn(array $subject): bool =>
            \App\Core\SubjectGroup::normalize($subject['curriculum_group'] ?? null) === $subjectCheckboxGroupKey
    ));
    if ($subjectCheckboxItems === []) {
        continue;
    }
    $subjectCheckboxPrinted += count($subjectCheckboxItems);
    ?>
    <div style="font-size:11px;font-weight:700;letter-spacing:.03em;color:var(--ink-500);margin:6px 0 2px;">
        <?= htmlspecialchars($subjectCheckboxGroupLabel, ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php foreach ($subjectCheckboxItems as $subject): ?>
        <label style="display:flex;align-items:center;gap:8px;min-height:44px;padding:6px 8px;font-size:13px;cursor:pointer;">
            <input type="checkbox" class="<?= htmlspecialchars($subjectCheckboxClass, ENT_QUOTES, 'UTF-8') ?>" name="subject_ids[]" value="<?= (int)$subject['id'] ?>" <?= in_array((int)$subject['id'], $subjectCheckboxIds, true) ? 'checked' : '' ?>>
            <span><?= htmlspecialchars(trim((string)($subject['code'] ?? '') . ' - ' . (string)($subject['name'] ?? '')), ENT_QUOTES, 'UTF-8') ?></span>
        </label>
    <?php endforeach; ?>
<?php endforeach; ?>
<?php if ($subjectCheckboxPrinted === 0): ?>
    <span style="font-size:12.5px;color:var(--ink-500);">Belum ada mapel terdaftar.</span>
<?php endif; ?>
