<?php
namespace Snt\Service;

use DomainException;

final class DocumentService
{
    private $documents;
    private $root;
    public function __construct($db, $root) { $this->documents = new \Snt\Repository\DocumentRepository($db); $this->root = $root; }
    public function download(array $user, $kind, $id)
    {
        if (!is_string($id) || !ctype_digit($id)) throw new DomainException('Некорректный документ', 400);
        if ($kind === 'act') $document = $this->documents->act($id);
        elseif ($kind === 'fhd') $document = $this->documents->report($id);
        else throw new DomainException('Неизвестный тип документа', 400);
        if (!$document) throw new DomainException('Документ не найден', 404);
        if ($kind === 'act' && empty($user['is_admin']) && (empty($document['visible']) || (!empty($document['user']) && (int)$document['user'] !== (int)$user['id']))) throw new DomainException('Нет доступа к документу', 403);
        $directory = realpath($this->root . '/uploads');
        $file = realpath($this->root . '/' . $document['path']);
        if (!$directory || !$file || strpos($file, $directory . DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) throw new DomainException('Файл не найден', 404);
        return ['path'=>$file, 'name'=>basename($file), 'size'=>filesize($file)];
    }
}
