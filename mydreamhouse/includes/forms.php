<?php
/**
 * Generic form helpers.
 * A field definition looks like:
 *   'c_name' => ['label' => 'Name', 'type' => 'text', 'required' => true, 'full' => false, 'options' => [value => label]]
 * Types: text, email, password, number, tel, url, textarea, date, select
 */
function render_fields(array $fields, array $vals = [], bool $isNew = true): void {
    foreach ($fields as $name => $f) {
        $type = $f['type'] ?? 'text';
        $req  = !empty($f['required']) && !($type === 'password' && !$isNew);
        $v    = $vals[$name] ?? ($f['default'] ?? '');
        $id   = 'f_' . $name;
        echo '<div class="field' . (!empty($f['full']) || $type === 'textarea' ? ' full' : '') . '">';
        echo '<label for="' . $id . '">' . e($f['label']) . ($req ? ' <span class="req">*</span>' : '') . '</label>';
        if ($type === 'textarea') {
            echo '<textarea id="' . $id . '" name="' . $name . '" rows="4"' . ($req ? ' required' : '') . '>' . e($v) . '</textarea>';
        } elseif ($type === 'select') {
            echo '<select id="' . $id . '" name="' . $name . '"' . ($req ? ' required' : '') . '>';
            if (!$req || $v === '') echo '<option value="">Select…</option>';
            foreach ($f['options'] as $ov => $ol) {
                if (array_is_list($f['options'])) $ov = $ol;   // plain list: value = label
                echo '<option value="' . e($ov) . '"' . ((string)$v === (string)$ov ? ' selected' : '') . '>' . e($ol) . '</option>';
            }
            echo '</select>';
        } else {
            $extra = '';
            if ($type === 'number') $extra = ' step="' . e($f['step'] ?? 'any') . '" min="0"';
            $ph = ($type === 'password' && !$isNew) ? ' placeholder="Leave blank to keep current"' : '';
            $val = $type === 'password' ? '' : ' value="' . e($v) . '"';
            echo '<input id="' . $id . '" type="' . $type . '" name="' . $name . '"' . $val . $extra . $ph . ($req ? ' required' : '') . '>';
        }
        if (!empty($f['help'])) echo '<small class="muted small field-help">' . e($f['help']) . '</small>';
        echo '</div>';
    }
}

/** Reads POST values for the given fields. Fills $errors. Returns [column => value]. */
function collect_fields(array $fields, bool $isNew, array &$errors): array {
    $data = [];
    foreach ($fields as $name => $f) {
        $type = $f['type'] ?? 'text';
        $raw  = trim((string)($_POST[$name] ?? ''));
        $req  = !empty($f['required']);
        if ($type === 'password') {
            if ($raw === '') { if ($isNew && $req) $errors[] = $f['label'] . ' is required.'; continue; }
            if (strlen($raw) < 6) { $errors[] = 'Password must be at least 6 characters.'; continue; }
            $data[$name] = password_hash($raw, PASSWORD_DEFAULT);
            continue;
        }
        if ($raw === '') {
            if ($req) $errors[] = $f['label'] . ' is required.';
            $data[$name] = null;
            continue;
        }
        if ($type === 'email' && !filter_var($raw, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Enter a valid email address.'; continue; }
        if ($type === 'url' && !filter_var($raw, FILTER_VALIDATE_URL)) { $errors[] = 'Enter a valid URL.'; continue; }
        if ($type === 'tel') {
            $digits = preg_replace('/\D+/', '', $raw);
            if (!preg_match('/^\+?[0-9][0-9\s().-]*$/', $raw) || strlen((string)$digits) < 7 || strlen((string)$digits) > 15) { $errors[] = 'Enter a valid phone number with 7 to 15 digits.'; continue; }
        }
        if ($type === 'number' && !is_numeric($raw)) { $errors[] = $f['label'] . ' must be a number.'; continue; }
        if ($type === 'number' && (float)$raw < 0) { $errors[] = $f['label'] . ' cannot be negative.'; continue; }
        if ($type === 'select') {
            $opts = $f['options'];
            $ok = array_is_list($opts) ? in_array($raw, $opts, true) : array_key_exists($raw, $opts);
            if (!$ok) { $errors[] = 'Choose a valid option for ' . $f['label'] . '.'; continue; }
        }
        if (!empty($f['max']) && mb_strlen($raw) > $f['max']) { $errors[] = $f['label'] . ' is too long.'; continue; }
        $data[$name] = $raw;
    }
    return $data;
}

/** Insert (no $id) or update (with $id). Column names must come from trusted code, never from users. */
function save_row(string $table, string $pk, array $data, ?int $id = null): int {
    $pdo = db();
    if ($id) {
        if (!$data) return $id;
        $sets = [];
        foreach ($data as $k => $_) $sets[] = "`$k` = :$k";
        $data['__id'] = $id;
        $pdo->prepare("UPDATE `$table` SET " . implode(', ', $sets) . " WHERE `$pk` = :__id")->execute($data);
        return $id;
    }
    $cols = array_keys($data);
    $sql = "INSERT INTO `$table` (`" . implode('`,`', $cols) . "`) VALUES (:" . implode(', :', $cols) . ")";
    $pdo->prepare($sql)->execute($data);
    return (int)$pdo->lastInsertId();
}

function delete_form(int $id, string $msg = 'Delete this record? This cannot be undone.', string $label = 'Delete'): string {
    return '<form method="post" class="inline" data-confirm="' . e($msg) . '">' . csrf_field()
        . '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' . $id . '">'
        . '<button class="btn sm danger" type="submit">' . e($label) . '</button></form>';
}
