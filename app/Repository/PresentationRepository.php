<?php
namespace Snt\Repository;

final class PresentationRepository
{
    private $db;
    public function __construct($db) { $this->db = $db; }
    public function setting($name) { return $this->db->getOne('SELECT `data` FROM `settings` WHERE `cfgname` = ?s', $name); }
    public function comments($news) { return $this->db->getOne('SELECT COUNT(*) FROM news_comments WHERE news = ?i AND is_del = 0', $news); }
    public function latestRelease() { return $this->db->getRow('SELECT `version`, `date` FROM `changelog` ORDER BY `id` DESC LIMIT 1'); }
}
