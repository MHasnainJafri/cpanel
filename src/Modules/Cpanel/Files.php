<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Response;

/**
 * File manager (UAPI "Fileman"). Paths are relative to the account's home directory
 * unless they start with "/".
 */
class Files extends Module
{
    /**
     * @param array<string,mixed> $options show_hidden, include_mime, include_permissions, types...
     */
    public function list(string $directory = 'public_html', array $options = []): Response
    {
        return $this->uapi('Fileman', 'list_files', ['dir' => $directory] + $options);
    }

    public function info(string $path): Response
    {
        return $this->uapi('Fileman', 'get_file_information', ['path' => $path]);
    }

    /**
     * Read a text file: read('public_html', '.htaccess'). The content is in data('content').
     */
    public function read(string $directory, string $file): Response
    {
        return $this->uapi('Fileman', 'get_file_content', ['dir' => $directory, 'file' => $file]);
    }

    /**
     * Create or overwrite a text file.
     */
    public function write(string $directory, string $file, string $content): Response
    {
        return $this->uapi('Fileman', 'save_file_content', ['dir' => $directory, 'file' => $file, 'content' => $content]);
    }

    /**
     * Upload local files into $directory.
     *
     * @param string|string[] $localPaths
     */
    public function upload(string $directory, $localPaths, bool $overwrite = false): Response
    {
        $params = ['dir' => $directory, 'overwrite' => $overwrite ? 1 : 0];

        foreach (array_values((array) $localPaths) as $index => $path) {
            if (! is_file($path) || ! is_readable($path)) {
                throw new \InvalidArgumentException(sprintf('Cannot read the file to upload: %s', $path));
            }
            $params['file-'.$index] = new \CURLFile($path, '', basename($path));
        }

        return $this->uapi('Fileman', 'upload_files', $params);
    }

    public function copy(string $source, string $destination): Response
    {
        return $this->uapi('Fileman', 'copy_file', ['source' => $source, 'destination' => $destination]);
    }

    public function move(string $source, string $destination): Response
    {
        return $this->uapi('Fileman', 'move_file', ['source' => $source, 'destination' => $destination]);
    }

    public function rename(string $source, string $destination): Response
    {
        return $this->uapi('Fileman', 'rename_file', ['source' => $source, 'destination' => $destination]);
    }

    /**
     * Move a file or directory to the trash (recoverable).
     */
    public function trash(string $path): Response
    {
        return $this->uapi('Fileman', 'trash_file', ['path' => $path]);
    }

    public function restore(string $path): Response
    {
        return $this->uapi('Fileman', 'restore_from_trash', ['path' => $path]);
    }

    /**
     * Delete a file permanently. Prefer trash() when in doubt.
     */
    public function delete(string $path): Response
    {
        return $this->uapi('Fileman', 'delete_file', ['path' => $path]);
    }

    /**
     * @param int|null $olderThanDays only empty items trashed more than this many days ago
     */
    public function emptyTrash(?int $olderThanDays = null): Response
    {
        return $this->uapi('Fileman', 'empty_trash', ['older_than' => $olderThanDays]);
    }

    /**
     * Create a directory: createDirectory('public_html', 'uploads').
     */
    public function createDirectory(string $parent, string $name, string $permissions = '0755'): Response
    {
        return $this->api2('Fileman', 'mkdir', ['path' => $parent, 'name' => $name, 'permissions' => $permissions]);
    }

    /**
     * Change permissions, e.g. chmod('public_html/wp-config.php', '0600').
     */
    public function chmod(string $path, string $permissions): Response
    {
        return $this->api2('Fileman', 'fileop', ['op' => 'chmod', 'sourcefiles' => $path, 'metadata' => $permissions, 'doubledecode' => 0]);
    }

    /**
     * Extract an archive into a directory.
     */
    public function extract(string $archive, string $destination): Response
    {
        return $this->api2('Fileman', 'fileop', ['op' => 'extract', 'sourcefiles' => $archive, 'destfiles' => $destination, 'doubledecode' => 0]);
    }

    /**
     * Compress files into an archive. $type: zip, tar, tar.gz (default), tar.bz2, gz, bz2.
     *
     * @param string|string[] $paths
     */
    public function compress($paths, string $archive, string $type = 'tar.gz'): Response
    {
        return $this->api2('Fileman', 'fileop', [
            'op' => 'compress',
            'sourcefiles' => implode(',', (array) $paths),
            'destfiles' => $archive,
            'metadata' => $type,
            'doubledecode' => 0,
        ]);
    }
}
