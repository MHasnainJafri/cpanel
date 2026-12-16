<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Response;

/**
 * Git™ Version Control: repositories and deployments (UAPI "VersionControl").
 *
 * Deployment runs the tasks in the repository's .cpanel.yml file.
 */
class Git extends Module
{
    public function repositories(): Response
    {
        return $this->uapi('VersionControl', 'retrieve');
    }

    /**
     * Create a repository, or clone one when $cloneUrl is given:
     *
     *     $cpanel->git()->create('my-app', '/home/user/repositories/my-app', 'https://github.com/acme/my-app.git');
     */
    public function create(string $name, string $path, ?string $cloneUrl = null): Response
    {
        return $this->uapi('VersionControl', 'create', [
            'name' => $name,
            'repository_root' => $path,
            'type' => 'git',
            'source_repository' => $cloneUrl === null ? null : (string) json_encode(['remote_name' => 'origin', 'url' => $cloneUrl], JSON_UNESCAPED_SLASHES),
        ]);
    }

    /**
     * Switch branch or rename; pass null to leave a value unchanged.
     */
    public function update(string $path, ?string $branch = null, ?string $name = null): Response
    {
        return $this->uapi('VersionControl', 'update', ['repository_root' => $path, 'branch' => $branch, 'name' => $name]);
    }

    /**
     * Pull the latest commits of $branch from the remote and check it out.
     */
    public function pull(string $path, string $branch = 'main'): Response
    {
        return $this->uapi('VersionControl', 'update', ['repository_root' => $path, 'branch' => $branch]);
    }

    /**
     * Run the deployment tasks from .cpanel.yml.
     */
    public function deploy(string $path): Response
    {
        return $this->uapi('VersionControlDeployment', 'create', ['repository_root' => $path]);
    }

    public function deployments(): Response
    {
        return $this->uapi('VersionControlDeployment', 'retrieve');
    }

    /**
     * Stop managing a repository with cPanel (files are left alone).
     */
    public function delete(string $path): Response
    {
        return $this->uapi('VersionControl', 'delete', ['repository_root' => $path]);
    }
}
