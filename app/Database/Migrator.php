<?php
namespace Snt\Database;

final class Migrator
{
    private $db;
    private $directory;
    public function __construct($db, $directory) { $this->db=$db; $this->directory=$directory; }
    public static function normalize($sql)
    {
        $sql=preg_replace('/ AUTO_INCREMENT=\d+/', '', $sql);
        // MySQL 8.0 releases spell the same three-byte charset differently.
        // Skip literals and identifiers: their contents are not schema keywords.
        $quoted = "'(?:[^'\\\\]|\\\\.|'')*'|\"(?:[^\"\\\\]|\\\\.|\"\")*\"|`(?:[^`]|``)*`";
        $sql=preg_replace('/(?:'.$quoted.')(*SKIP)(*F)|\b(CHARACTER SET\s+|CHARSET=)utf8\b/', '${1}utf8mb3', $sql);
        $sql=preg_replace('/(?:'.$quoted.')(*SKIP)(*F)|\b(COLLATE[ =]+)utf8_([a-z0-9_]+)\b/', '${1}utf8mb3_${2}', $sql);
        // MySQL may spell out a redundant column charset after recreating a table.
        $sql=preg_replace('/ CHARACTER SET ([a-z0-9]+) COLLATE (\1_[a-z0-9_]+)/', ' COLLATE $2', $sql);
        return trim($sql);
    }
    private function files()
    {
        $files=glob($this->directory.'/*'); sort($files, SORT_STRING);
        $result=[]; $expected=1;
        foreach ($files as $file) {
            if (!preg_match('/^(\d{4})_[a-z0-9_]+\.(json|sql)$/D',basename($file),$match)) throw new \RuntimeException('Invalid migration filename');
            if ((int)$match[1] !== $expected++) throw new \RuntimeException('Migration sequence has a gap or duplicate');
            $result[basename($file)]=['path'=>$file,'checksum'=>hash_file('sha256',$file)];
        }
        if (!$result) throw new \RuntimeException('No migrations found');
        return $result;
    }
    private function exists($table) { return (bool)$this->db->getOne('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?s',$table); }
    public function status()
    {
        $files=$this->files();
        $applied=$this->exists('schema_migrations') ? $this->db->getAll('SELECT version,checksum,state FROM schema_migrations ORDER BY version') : [];
        $seen=[];
        foreach ($applied as $row) {
            $id=$row['version'];
            if (!isset($files[$id])) throw new \RuntimeException('Database has a migration absent from this release: '.$id);
            if (!hash_equals($files[$id]['checksum'],$row['checksum'])) throw new \RuntimeException('Migration checksum mismatch: '.$id);
            if ($row['state'] !== 'applied') throw new \RuntimeException('Incomplete migration; inspect and recover before continuing: '.$id);
            $seen[$id]=true;
        }
        $pending=false; $result=[];
        foreach ($files as $id=>$file) {
            if (!isset($seen[$id])) $pending=true;
            elseif ($pending) throw new \RuntimeException('Applied migrations are out of order');
            $result[$id]=isset($seen[$id]) ? 'applied' : 'pending';
        }
        return $result;
    }
    public function migrate()
    {
        $lock='snt_migrate_'.substr(hash('sha256',(string)$this->db->getOne('SELECT DATABASE()')),0,40);
        if ((int)$this->db->getOne('SELECT GET_LOCK(?s,0)',$lock)!==1) throw new \RuntimeException('Another migration process holds the lock');
        try {
            $status=$this->status(); // Validate history before any DDL.
            $this->db->query("CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, checksum CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, state VARCHAR(16) NOT NULL, applied_at TIMESTAMP NULL DEFAULT NULL) ENGINE=InnoDB");
            $files=$this->files();
            foreach ($status as $id=>$state) {
                if ($state==='applied') continue;
                $file=$files[$id];
                if (substr($id,-5)==='.json') {
                    // Baseline is resumable: every existing table is checked, never altered.
                    $tables=json_decode(file_get_contents($file['path']),true);
                    if (!is_array($tables) || !$tables) throw new \RuntimeException('Invalid baseline');
                    foreach ($tables as $table=>$ddl) if ($this->exists($table)) $this->verifyTable($table,$ddl);
                    foreach ($tables as $table=>$ddl) {
                        if (!$this->exists($table)) $this->db->query($ddl);
                        $this->verifyTable($table,$ddl);
                    }
                    $this->db->query("INSERT INTO schema_migrations (version,checksum,state,applied_at) VALUES (?s,?s,'applied',CURRENT_TIMESTAMP)",$id,$file['checksum']);
                } else {
                    // Exactly one statement per SQL migration. Never split SQL on semicolons.
                    $this->db->query("INSERT INTO schema_migrations (version,checksum,state) VALUES (?s,?s,'running')",$id,$file['checksum']);
                    $this->db->query(file_get_contents($file['path']));
                    $this->db->query("UPDATE schema_migrations SET state='applied',applied_at=CURRENT_TIMESTAMP WHERE version=?s",$id);
                }
            }
            return $this->status();
        } finally { $this->db->getOne('SELECT RELEASE_LOCK(?s)',$lock); }
    }
    private function verifyTable($table,$ddl)
    {
        $row=$this->db->getRow('SHOW CREATE TABLE ?n',$table);
        if (!isset($row['Create Table']) || self::normalize($row['Create Table'])!==self::normalize($ddl)) throw new \RuntimeException('Baseline schema differs for table: '.$table.'; reconcile explicitly before adoption');
    }
}
