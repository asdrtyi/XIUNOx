<?php
!defined('DEBUG') AND exit('Access Denied');

// 1.0.0 → 1.0.1+ 后续结构变更走此文件（幂等）
// 示例：
// $cols = db_sql_find("SHOW COLUMNS FROM {$db->tablepre}xyi_avatar_frame_frame");
// $has_xxx = FALSE;
// foreach ($cols as $c) { if ($c['Field'] == 'xxx') { $has_xxx = TRUE; break; } }
// if (!$has_xxx) {
//     db_exec("ALTER TABLE {$db->tablepre}xyi_avatar_frame_frame ADD COLUMN xxx int(11) NOT NULL DEFAULT 0");
// }
