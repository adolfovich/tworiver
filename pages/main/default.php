<?php
if (!defined('SNT_BOOTSTRAPPED')) { http_response_code(404); exit; }


$result_news = $db->getAll("SELECT * FROM `news` WHERE `is_del` = 0 AND `date_end` IS NULL OR `is_del` = 0 AND `date_end` >= '$curdate' ORDER BY `important` DESC, `date_crate` DESC");

$newsCommentCounts = [];
foreach ($result_news as $news) $newsCommentCounts[$news['id']] = $isLoggedIn && $news['discussed'] == 1 ? $presentation->comments($news['id']) : 0;
include ('tpl/main/default.tpl');
