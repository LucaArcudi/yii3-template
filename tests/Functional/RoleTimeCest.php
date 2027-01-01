<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Core\Role\RoleRepository;
use App\Core\User\UserEntity;
use App\Core\User\UserIdentity;
use App\Core\User\UserRepository;
use App\Environment;
use Codeception\Attribute\Group;
use HttpSoft\Message\ServerRequest;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\User\CurrentUser;
use Yiisoft\Yii\Runner\Http\HttpApplicationRunner;

use function PHPUnit\Framework\assertSame;
use function PHPUnit\Framework\assertStringContainsString;
use function PHPUnit\Framework\assertStringNotContainsString;

#[Group('database')]
final class RoleTimeCest
{
    private HttpApplicationRunner $runner;
    private ConnectionInterface $db;

    public function _before(): void
    {
        $this->runner = new HttpApplicationRunner(rootPath: dirname(__DIR__, 2), environment: Environment::appEnv());
        $this->db = $this->runner->getContainer()->get(ConnectionInterface::class);
        $this->db->beginTransaction();
    }

    public function _after(): void
    {
        if (!isset($this->db)) {
            return;
        }

        try {
            $this->db->getTransaction()?->rollBack();
        } finally {
            $this->db->close();
        }
    }

    public function italianDayIncludesBothOccurrencesOfTheRepeatedHour(): void
    {
        assertSame('+00:00', $this->db->createCommand('SELECT @@session.time_zone')->queryScalar());

        $container = $this->runner->getContainer();
        $admin = $container->get(RoleRepository::class)->findIdByCode('ADMIN');
        $user = new UserEntity(email: 'time-test@example.test', name: 'Time Test');
        $id = $container->get(UserRepository::class)->createWithRoles($user, [$admin]);
        $container->get(CurrentUser::class)->overrideIdentity(new UserIdentity((string) $id, $user->email, $user->name));

        foreach ([
            'BEFORE' => '2026-10-24 21:59:59',
            'START' => '2026-10-24 22:00:00',
            'SUMMER' => '2026-10-25 00:15:00',
            'WINTER' => '2026-10-25 01:15:00',
            'END' => '2026-10-25 22:59:59',
            'AFTER' => '2026-10-25 23:00:00',
        ] as $code => $createdAt) {
            $this->db->createCommand()->insert('{{%core_role}}', [
                'name' => 'Test ' . $code,
                'code' => 'TIME_' . $code,
                'created_at' => $createdAt,
            ])->execute();
        }

        $query = ['code' => 'TIME_', 'created_at' => '2026-10-25'];
        $response = $this->runner->runAndGetResponse(new ServerRequest(
            uri: '/role?' . http_build_query($query),
            queryParams: $query,
        ));
        assertSame(200, $response->getStatusCode());
        $html = (string) $response->getBody();
        assertStringContainsString('data-time-zone="Europe/Rome"', $html);
        assertStringContainsString('25/10/2026 00:00', $html);
        assertSame(2, substr_count($html, '25/10/2026 02:15'));
        assertStringContainsString('25/10/2026 23:59', $html);
        assertStringNotContainsString('TIME_BEFORE', $html);
        assertStringNotContainsString('TIME_AFTER', $html);
    }
}
