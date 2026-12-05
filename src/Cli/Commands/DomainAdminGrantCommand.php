<?php

declare(strict_types=1);

namespace Damoony\Cli\Commands;

use Damoony\Cli\CommandInterface;
use Damoony\Cli\Context;
use Damoony\Cli\Result;
use Damoony\Data\Admin\DomainAdminService;
use Damoony\Data\Db\Connection;
use Damoony\Data\Db\DataProvider\GlobalUserProvider;

final class DomainAdminGrantCommand implements CommandInterface
{
    public function __construct(private readonly ?Connection $db)
    {
    }

    public function name(): string
    {
        return 'domainadmin:grant';
    }

    public function description(): string
    {
        return 'Выдать доменную admin-роль (--login=, --role=domainadmin|superadmin)';
    }

    public function run(array $args, Context $context): Result
    {
        $r = new Result();
        if (!$this->db instanceof Connection) {
            $r->error('БД не сконфигурирована');

            return $r;
        }

        $login = (string) ($args['login'] ?? '');
        $role = (string) ($args['role'] ?? 'domainadmin');
        if (!in_array($role, ['domainadmin', 'superadmin'], true)) {
            $r->error('role должен быть domainadmin или superadmin');

            return $r;
        }

        $provider = new GlobalUserProvider($this->db, '', 'local', 'www');
        $user = $provider->by_login($login);
        if ($user === []) {
            $r->error('Пользователь не найден: ' . $login);

            return $r;
        }

        new DomainAdminService($this->db)->grant((int) $user['id'], $role);
        $r->data = ['login' => $login, 'role' => $role];
        $context->step('Доменная роль выдана', true, $login . ' / ' . $role);

        return $r;
    }
}
