<?php

/**
 * Treinamentos e seus arquivos (vídeos, PDFs, instaladores, páginas HTML).
 * Os arquivos ficam em files/_plugins/traininghub, fora da pasta pública do GLPI,
 * e só saem pelo front/file.php, que confere o direito de leitura.
 */
class PluginTraininghubTraining extends CommonGLPI {

    public const T_TRAIN = 'glpi_plugin_traininghub_trainings';
    public const T_FILE  = 'glpi_plugin_traininghub_files';

    /** Extensões aceitas e como cada uma é tratada. */
    public const TYPES = [
        'mp4'  => ['video/mp4', 'video'],
        'webm' => ['video/webm', 'video'],
        'pdf'  => ['application/pdf', 'pdf'],
        'html' => ['text/html', 'page'],
        'htm'  => ['text/html', 'page'],
        'png'  => ['image/png', 'image'],
        'jpg'  => ['image/jpeg', 'image'],
        'jpeg' => ['image/jpeg', 'image'],
        'gif'  => ['image/gif', 'image'],
        'webp' => ['image/webp', 'image'],
        'zip'  => ['application/zip', 'install'],
        'msi'  => ['application/x-msi', 'install'],
        'exe'  => ['application/vnd.microsoft.portable-executable', 'install'],
        'bat'  => ['application/octet-stream', 'install'],
        'cmd'  => ['application/octet-stream', 'install'],
        'ps1'  => ['application/octet-stream', 'install'],
        'reg'  => ['application/octet-stream', 'install'],
        '7z'   => ['application/x-7z-compressed', 'install'],
        'txt'  => ['text/plain', 'doc'],
        'md'   => ['text/plain', 'doc'],
        'csv'  => ['text/csv', 'doc'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'doc'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'doc'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'doc'],
    ];

    public const KIND_ICON = [
        'video'   => 'ti ti-movie',
        'pdf'     => 'ti ti-file-type-pdf',
        'page'    => 'ti ti-browser',
        'image'   => 'ti ti-photo',
        'install' => 'ti ti-package',
        'doc'     => 'ti ti-file-text',
    ];

    public static function getTypeName($nb = 0) {
        return 'Treinamento';
    }

    public static function canRead(): bool {
        return Session::haveRight(PluginTraininghubProfile::RIGHT, READ);
    }

    public static function canManage(): bool {
        return Session::haveRight(PluginTraininghubProfile::RIGHT, UPDATE);
    }

    public static function storageDir(): string {
        $dir = GLPI_PLUGIN_DOC_DIR . '/traininghub';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
            self::fixOwner($dir);
        }
        return $dir;
    }

    /**
     * Instalação pelo console roda como root: os arquivos copiados passam a ser do mesmo
     * dono da pasta files/_plugins (o usuário do servidor web), senão o Apache não os lê.
     */
    public static function fixOwner(string $path): void {
        if (function_exists('posix_geteuid') && posix_geteuid() === 0 && is_dir(GLPI_PLUGIN_DOC_DIR)) {
            @chown($path, fileowner(GLPI_PLUGIN_DOC_DIR));
            @chgrp($path, filegroup(GLPI_PLUGIN_DOC_DIR));
        }
    }

    public static function ext(string $filename): string {
        return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    }

    public static function kind(string $filename): string {
        return self::TYPES[self::ext($filename)][1] ?? 'doc';
    }

    // ------------------------------------------------------------------ leitura

    /** Lista de treinamentos (com contagem de arquivos por tipo). */
    public static function all(bool $withInactive = false, string $search = '', string $category = ''): array {
        global $DB;
        $where = [];
        if (!$withInactive) {
            $where['is_active'] = 1;
        }
        if ($category !== '') {
            $where['category'] = $category;
        }
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = ['OR' => [
                'name'     => ['LIKE', $like],
                'summary'  => ['LIKE', $like],
                'category' => ['LIKE', $like],
                'content'  => ['LIKE', $like],
            ]];
        }
        $rows = [];
        foreach ($DB->request([
            'FROM'  => self::T_TRAIN,
            'WHERE' => $where,
            'ORDER' => ['category ASC', 'sort ASC', 'name ASC'],
        ]) as $r) {
            $r['kinds'] = [];
            $r['files'] = 0;
            $rows[(int)$r['id']] = $r;
        }
        if ($rows) {
            foreach ($DB->request(['FROM' => self::T_FILE, 'WHERE' => ['trainings_id' => array_keys($rows)]]) as $f) {
                $k = self::kind($f['filename']);
                $rows[(int)$f['trainings_id']]['kinds'][$k] = ($rows[(int)$f['trainings_id']]['kinds'][$k] ?? 0) + 1;
                $rows[(int)$f['trainings_id']]['files']++;
            }
        }
        return array_values($rows);
    }

    public static function categories(bool $withInactive = false): array {
        global $DB;
        $where = ['category' => ['<>', '']];
        if (!$withInactive) {
            $where['is_active'] = 1;
        }
        $out = [];
        foreach ($DB->request([
            'SELECT' => ['category'],
            'COUNT'  => 'cpt',
            'FROM'   => self::T_TRAIN,
            'WHERE'  => $where,
            'GROUPBY' => 'category',
            'ORDER'  => 'category ASC',
        ]) as $r) {
            $out[$r['category']] = (int)$r['cpt'];
        }
        return $out;
    }

    public static function get(int $id): ?array {
        global $DB;
        $r = $DB->request(['FROM' => self::T_TRAIN, 'WHERE' => ['id' => $id]])->current();
        return $r ?: null;
    }

    public static function files(int $trainingId): array {
        global $DB;
        return iterator_to_array($DB->request([
            'FROM'  => self::T_FILE,
            'WHERE' => ['trainings_id' => $trainingId],
            'ORDER' => ['sort ASC', 'id ASC'],
        ]), false);
    }

    public static function file(int $id): ?array {
        global $DB;
        $r = $DB->request(['FROM' => self::T_FILE, 'WHERE' => ['id' => $id]])->current();
        return $r ?: null;
    }

    // ------------------------------------------------------------------ escrita

    public static function save(array $in, int $id = 0): int {
        global $DB;
        $data = [
            'name'      => mb_substr(trim((string)($in['name'] ?? '')), 0, 255),
            'category'  => mb_substr(trim((string)($in['category'] ?? '')), 0, 100),
            'summary'   => mb_substr(trim((string)($in['summary'] ?? '')), 0, 500),
            'content'   => (string)($in['content'] ?? ''),
            'sort'      => (int)($in['sort'] ?? 0),
            'is_active' => !empty($in['is_active']) ? 1 : 0,
            'date_mod'  => $_SESSION['glpi_currenttime'] ?? date('Y-m-d H:i:s'),
        ];
        if ($id > 0) {
            $DB->update(self::T_TRAIN, $data, ['id' => $id]);
            return $id;
        }
        $data['users_id']      = (int)Session::getLoginUserID();
        $data['date_creation'] = $data['date_mod'];
        $DB->insert(self::T_TRAIN, $data);
        return (int)$DB->insertId();
    }

    public static function delete(int $id): void {
        global $DB;
        foreach (self::files($id) as $f) {
            self::deleteFile((int)$f['id']);
        }
        $DB->delete(self::T_TRAIN, ['id' => $id]);
    }

    /** Guarda um arquivo (de upload ou de um caminho local) e registra no treinamento. */
    public static function addFile(int $trainingId, string $source, string $filename, string $label = '', bool $uploaded = true, int $sort = 0): int {
        global $DB;
        $filename = self::cleanName($filename);
        $ext = self::ext($filename);
        if (!isset(self::TYPES[$ext])) {
            throw new RuntimeException('Tipo de arquivo não permitido: .' . $ext);
        }
        $stored = bin2hex(random_bytes(16)) . '.' . $ext;
        $dest   = self::storageDir() . '/' . $stored;
        $ok = $uploaded ? move_uploaded_file($source, $dest) : copy($source, $dest);
        if (!$ok) {
            throw new RuntimeException('Não foi possível gravar o arquivo ' . $filename . ' em ' . self::storageDir() . '.');
        }
        @chmod($dest, 0640);
        self::fixOwner($dest);
        if ($sort === 0) {
            $sort = 10 * (count(self::files($trainingId)) + 1);
        }
        $DB->insert(self::T_FILE, [
            'trainings_id'  => $trainingId,
            'label'         => mb_substr(trim($label), 0, 255),
            'filename'      => $filename,
            'stored'        => $stored,
            'size'          => (int)filesize($dest),
            'sort'          => $sort,
            'users_id'      => (int)Session::getLoginUserID(),
            'date_creation' => $_SESSION['glpi_currenttime'] ?? date('Y-m-d H:i:s'),
        ]);
        return (int)$DB->insertId();
    }

    public static function updateFile(int $id, string $label, int $sort): void {
        global $DB;
        $DB->update(self::T_FILE, ['label' => mb_substr(trim($label), 0, 255), 'sort' => $sort], ['id' => $id]);
    }

    public static function deleteFile(int $id): void {
        global $DB;
        $f = self::file($id);
        if ($f) {
            $path = self::storageDir() . '/' . basename($f['stored']);
            if (is_file($path)) {
                @unlink($path);
            }
            $DB->delete(self::T_FILE, ['id' => $id]);
        }
    }

    public static function cleanName(string $name): string {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F"<>:|?*]/u', '', $name) ?? '';
        return mb_substr($name !== '' ? $name : 'arquivo', 0, 200);
    }

    // ------------------------------------------------------------------ envio

    /**
     * Entrega o arquivo. Vídeo, PDF e imagem abrem no navegador; página HTML abre isolada
     * (CSP sandbox); instaladores e o resto vão como download. Aceita Range (vídeo).
     */
    public static function stream(array $f, bool $inline): void {
        $path = self::storageDir() . '/' . basename($f['stored']);
        if (!is_file($path)) {
            http_response_code(404);
            echo 'Arquivo não encontrado no servidor.';
            exit;
        }
        $ext  = self::ext($f['filename']);
        $kind = self::kind($f['filename']);
        $mime = self::TYPES[$ext][0] ?? 'application/octet-stream';
        $size = filesize($path);
        $canInline = $inline && in_array($kind, ['video', 'pdf', 'image', 'page'], true);
        if ($kind === 'doc' && in_array($ext, ['txt', 'md', 'csv'], true) && $inline) {
            $canInline = true;
            $mime = 'text/plain';
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        session_write_close();
        @set_time_limit(0);

        $start = 0;
        $end   = $size - 1;
        $status = 200;
        if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
            if ($m[1] === '' && $m[2] !== '') {
                $start = max(0, $size - (int)$m[2]);
            } else {
                $start = (int)$m[1];
                if ($m[2] !== '') {
                    $end = min((int)$m[2], $size - 1);
                }
            }
            if ($start > $end || $start >= $size) {
                http_response_code(416);
                header('Content-Range: bytes */' . $size);
                exit;
            }
            $status = 206;
        }

        $name = $f['filename'];
        $ascii = preg_replace('/[^\x20-\x7E]/', '_', $name);
        http_response_code($status);
        header('Content-Type: ' . $mime . (str_starts_with($mime, 'text/') ? '; charset=utf-8' : ''));
        header('Content-Disposition: ' . ($canInline ? 'inline' : 'attachment') . '; filename="' . str_replace('"', '', $ascii) . '"; filename*=UTF-8\'\'' . rawurlencode($name));
        header('X-Content-Type-Options: nosniff');
        header('Accept-Ranges: bytes');
        header('Cache-Control: private, max-age=3600');
        if ($kind === 'page' && $canInline) {
            // A página roda isolada do GLPI (origem própria): não lê a sessão nem os cookies.
            header('Content-Security-Policy: sandbox allow-scripts allow-popups allow-popups-to-escape-sandbox allow-forms');
        }
        header('Content-Length: ' . ($end - $start + 1));
        if ($status === 206) {
            header("Content-Range: bytes $start-$end/$size");
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
            exit;
        }
        $fh = fopen($path, 'rb');
        fseek($fh, $start);
        $left = $end - $start + 1;
        while ($left > 0 && !feof($fh)) {
            $buf = fread($fh, (int)min(1048576, $left));
            if ($buf === false) {
                break;
            }
            echo $buf;
            flush();
            $left -= strlen($buf);
            if (connection_aborted()) {
                break;
            }
        }
        fclose($fh);
        exit;
    }

    // ------------------------------------------------------------------ apoio de tela

    public static function h($v): string {
        return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function url(string $page, array $params = []): string {
        $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
        $qs = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        return rtrim((string)($GLOBALS['CFG_GLPI']['root_doc'] ?? ''), '/') . '/plugins/traininghub/front/' . $page . ($qs !== '' ? '?' . $qs : '');
    }

    public static function size(int $bytes): string {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 1, ',', '.') . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0, ',', '.') . ' KB';
        }
        return $bytes . ' B';
    }

    public static function dateBr($date): string {
        $ts = empty($date) ? false : strtotime((string)$date);
        return $ts ? date('d/m/Y', $ts) : '';
    }

    /** Limite de upload do PHP em bytes (o menor entre upload_max_filesize e post_max_size). */
    public static function uploadLimit(): int {
        $conv = function ($v): int {
            $v = trim((string)$v);
            $n = (int)$v;
            return match (strtolower(substr($v, -1))) {
                'g' => $n * 1073741824,
                'm' => $n * 1048576,
                'k' => $n * 1024,
                default => $n,
            };
        };
        $a = $conv(ini_get('upload_max_filesize'));
        $b = $conv(ini_get('post_max_size'));
        if ($b <= 0) {
            return $a;
        }
        return $a > 0 ? min($a, $b) : $b;
    }

    public static function css(): void {
        echo <<<'CSS'
<style>
.thub { --thub-accent: #0b5d63; }
.thub .thub-hero { background: linear-gradient(120deg, #0b5d63, #12808a); color: #fff; border-radius: 10px; padding: 22px 26px; margin-bottom: 18px; }
.thub .thub-hero h1 { font-size: 1.5rem; margin: 0 0 4px; color: #fff; }
.thub .thub-hero p { margin: 0; opacity: .9; }
.thub .thub-hero .form-control { max-width: 420px; }
.thub .thub-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 16px; }
.thub .thub-chip { border: 1px solid var(--tblr-border-color, #dce1e7); border-radius: 999px; padding: 4px 12px; text-decoration: none; color: inherit; font-size: .875rem; }
.thub .thub-chip.active { background: var(--thub-accent); border-color: var(--thub-accent); color: #fff; }
.thub .thub-cat { font-size: .8rem; text-transform: uppercase; letter-spacing: .06em; color: var(--tblr-secondary, #667382); margin: 18px 0 8px; font-weight: 600; }
.thub .thub-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 14px; }
.thub .thub-card { display: flex; flex-direction: column; border: 1px solid var(--tblr-border-color, #dce1e7); border-radius: 10px; padding: 16px; text-decoration: none; color: inherit; background: var(--tblr-bg-surface, #fff); transition: border-color .15s, box-shadow .15s; }
.thub .thub-card:hover { border-color: var(--thub-accent); box-shadow: 0 4px 14px rgba(11, 93, 99, .12); }
.thub .thub-card .thub-ico { width: 40px; height: 40px; border-radius: 9px; background: rgba(11, 93, 99, .1); color: var(--thub-accent); display: grid; place-items: center; font-size: 1.35rem; margin-bottom: 10px; }
.thub .thub-card h3 { font-size: 1rem; margin: 0 0 6px; }
.thub .thub-card p { font-size: .875rem; color: var(--tblr-secondary, #667382); margin: 0 0 12px; flex: 1; }
.thub .thub-tags { display: flex; flex-wrap: wrap; gap: 6px; font-size: .78rem; color: var(--tblr-secondary, #667382); }
.thub .thub-tags span { display: inline-flex; align-items: center; gap: 4px; }
.thub .thub-content { font-size: .95rem; line-height: 1.6; }
.thub .thub-content h2 { font-size: 1.2rem; margin-top: 1.4em; }
.thub .thub-content h3 { font-size: 1.05rem; margin-top: 1.2em; }
.thub .thub-content code, .thub .thub-content pre { background: rgba(11, 93, 99, .07); border-radius: 4px; padding: 1px 5px; }
.thub .thub-content pre { padding: 10px 12px; white-space: pre-wrap; }
.thub .thub-content img { max-width: 100%; height: auto; }
.thub .thub-video { width: 100%; border-radius: 8px; background: #000; max-height: 70vh; }
.thub .thub-frame { width: 100%; height: 78vh; border: 1px solid var(--tblr-border-color, #dce1e7); border-radius: 8px; }
.thub .thub-dl { display: flex; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px solid var(--tblr-border-color, #eef0f3); }
.thub .thub-dl:last-child { border-bottom: 0; }
.thub .thub-dl .thub-ico { font-size: 1.4rem; color: var(--thub-accent); }
.thub .thub-dl .thub-meta { flex: 1; min-width: 0; }
.thub .thub-dl .thub-meta b { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.thub .thub-dl .thub-meta small { color: var(--tblr-secondary, #667382); }
.thub .thub-gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 10px; }
.thub .thub-gallery img { width: 100%; border-radius: 6px; border: 1px solid var(--tblr-border-color, #dce1e7); }
.thub .thub-empty { text-align: center; padding: 40px 10px; color: var(--tblr-secondary, #667382); }
@media (min-width: 992px) { .thub .thub-side { position: sticky; top: 12px; } }
</style>
CSS;
    }
}
