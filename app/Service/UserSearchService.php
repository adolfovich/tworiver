<?php
namespace Snt\Service;

final class UserSearchService
{
    private $repository;
    public function __construct($db) { $this->repository = new \Snt\Repository\UserSearchRepository($db); }
    public function search(array $input)
    {
        $text = $input['string'] ?? '';
        $sort = $input['sorting'] ?? 'area';
        if (!is_string($text) || strlen($text) > 500 || !is_string($sort) || !in_array($sort, ['area','name','balance','id'], true)) throw new \InvalidArgumentException('Некорректный поиск');
        $numbers = [];
        foreach (['balance'=>[1,3,1], 'page'=>[1,1000000,1], 'page_size'=>[1,100,25]] as $key=>$rule) {
            $value = $input[$key] ?? $rule[2];
            if (!is_scalar($value) || !preg_match('/^[0-9]+$/D', (string)$value) || $value < $rule[0] || $value > $rule[1]) throw new \InvalidArgumentException('Некорректная страница или баланс');
            $numbers[$key] = (int)$value;
        }
        $keys = [];
        foreach ($this->repository->candidates($text, $sort) as $row) $keys[$row['id']] = $row['sort_key'];
        if ($sort === 'area' || $sort === 'name') natsort($keys); else asort($keys);
        $total = count($keys);
        $pages = max(1, (int)ceil($total / $numbers['page_size']));
        $page = min($numbers['page'], $pages);
        $ids = array_slice(array_keys($keys), ($page-1)*$numbers['page_size'], $numbers['page_size']);
        $rows = [];
        if ($ids) {
            foreach ($this->repository->users($ids, $numbers['balance']) as $row) { $row['contracts'] = []; $row['counters'] = []; $rows[$row['id']] = $row; }
            foreach ($this->repository->contracts($ids) as $row) $rows[$row['user']]['contracts'][] = $row;
            foreach ($this->repository->counters($ids) as $row) $rows[$row['user_id']]['counters'][] = $row;
        }
        $ordered = [];
        foreach ($ids as $id) if (isset($rows[$id]['id'])) $ordered[] = $rows[$id];
        return ['rows'=>$ordered, 'total'=>$total, 'page'=>$page, 'page_size'=>$numbers['page_size'], 'pages'=>$pages];
    }
}
