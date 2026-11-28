<?php
/**
 * Opsi mata pelajaran dikelompokkan menurut kurikulum.
 *
 * @var array $subjects
 * @var int|string|null $subjectOptionsSelected
 */
$subjectOptionsSelected = (string)($subjectOptionsSelected ?? '');

foreach (\App\Core\SubjectGroup::labels() as $subjectOptionsKey => $subjectOptionsLabel):
    $subjectOptionsItems = array_values(array_filter(
        $subjects,
        static fn(array $subject): bool =>
            \App\Core\SubjectGroup::normalize($subject['curriculum_group'] ?? null) === $subjectOptionsKey
    ));
    if ($subjectOptionsItems === []) {
        continue;
    }
    ?>
    <optgroup label="<?= htmlspecialchars($subjectOptionsLabel, ENT_QUOTES, 'UTF-8') ?>">
        <?php foreach ($subjectOptionsItems as $subject): ?>
            <option value="<?= (int)$subject['id'] ?>" <?= $subjectOptionsSelected === (string)$subject['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars(trim((string)($subject['code'] ?? '') . ' - ' . (string)($subject['name'] ?? '')) . (isset($subject['is_active']) && (int)$subject['is_active'] !== 1 ? ' (nonaktif)' : ''), ENT_QUOTES, 'UTF-8') ?>
            </option>
        <?php endforeach; ?>
    </optgroup>
<?php endforeach; ?>
