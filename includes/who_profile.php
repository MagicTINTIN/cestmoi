<?php

require_once __DIR__ . '/../../../magictintin_db.php';
require_once __DIR__ . '/achievements.php';

function do_profile_exists(?PDO $dbm = null): array
{
    global $_USER;
    if (!$_USER) return [];
    $dbm ??= dbmConnect();

    // keyed on the immutable QSJ id only: a re-registered username must not inherit an old profile
    $stmt = $dbm->prepare('SELECT * FROM user_info WHERE qsj_id = ? LIMIT 1');
    $stmt->execute([$_USER["id"]]);
    $count = $stmt->rowcount();
    if ($count) return $stmt->fetch();
    else return [];
}

function get_who_profile_or_initialize(?PDO $dbm = null): array
{
    global $_USER;
    if (!$_USER) return [];
    $dbm ??= dbmConnect();

    $res = do_profile_exists($dbm);
    if ($res != []) return $res;

    // initialize who page if it doesn't exists yet
    $stmt = $dbm->prepare(
        'INSERT INTO user_info (username, qsj_id, displayed_name, description, points) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$_USER["username"], $_USER["id"], $_USER["username"], "Profil de " . $_USER["username"], 10]);

    // refetch
    return do_profile_exists($dbm);
}


function increment_bon_points(int $amount, ?string $dest = null, ?PDO $dbm = null): void
{
    global $_USER;
    if (!$_USER) return;
    $dbm ??= dbmConnect();

    $res = get_who_profile_or_initialize();
    if ($res == []) return;

    if ($dest) {
        $sql = "UPDATE user_info SET points = points + ? WHERE username = ?";
        $dbm->prepare($sql)->execute([$amount, $dest]);
    } else {
        $sql = "UPDATE user_info SET points = points + ? WHERE qsj_id = ?";
        $dbm->prepare($sql)->execute([$amount, $_USER["id"]]);
    }
    $newpoints = $res["points"] + $amount;
    $main_points_count = get_main_number($newpoints, [100, 500, 666]);
	if ($main_points_count > 0 && !has_achievement_tag("richesse", "$main_points_count",  $dbm))
	    add_achievement_tag("richesse", "$main_points_count", $dbm);
}
