<?php

declare(strict_types=1);

/**
 * OpenDXP
 *
 * This source file is licensed under the GNU General Public License version 3 (GPLv3).
 *
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) OpenDXP (https://www.opendxp.io)
 * @license    https://www.gnu.org/licenses/gpl-3.0.html  GNU General Public License version 3 (GPLv3)
 */

namespace OpenDxp\Bundle\AdminBundle\Service\Portal;

use OpenDxp\Bundle\AdminBundle\Perspective\Config;
use OpenDxp\Bundle\AdminBundle\Repository\DashboardRepository;
use OpenDxp\Model\User;

final class DashboardService
{
    public function __construct(private readonly DashboardRepository $repository)
    {
    }

    public function getAllDashboards(User $user): array
    {
        return $this->mergeWithPredefined($this->repository->load($user));
    }

    /**
     * Returns the dashboard including disabled portlets.
     */
    public function getDashboard(User $user, string $key = 'welcome'): array
    {
        $dashboard = $this->getAllDashboards($user)[$key] ?? null;
        if (!$dashboard) {
            return ['positions' => [[], []]];
        }

        // Stored columns can contain gaps and empty entries.
        $positions = array_map(
            static fn (?array $column): array => array_values(array_filter($column ?? [])),
            $dashboard['positions'] ?? [[], []],
        );

        $dashboard['positions'] = $this->addMissingIds($positions);

        return $dashboard;
    }

    /**
     * Returns the dashboard without disabled portlets.
     */
    public function getVisibleDashboard(User $user, string $key = 'welcome'): array
    {
        $dashboard = $this->getDashboard($user, $key);
        $disabledPortlets = $this->getDisabledPortlets($user);

        $dashboard['positions'] = array_map(
            static fn (array $column): array => array_values(array_filter(
                $column,
                static fn (array $portlet): bool => !array_key_exists($portlet['type'], $disabledPortlets),
            )),
            $dashboard['positions'],
        );

        return $dashboard;
    }

    public function saveDashboard(User $user, string $key, ?array $configuration = null): void
    {
        $dashboards = $this->getAllDashboards($user);
        $dashboards[$key] = $configuration ?: ['positions' => [[], []]];

        $this->repository->save($user, $dashboards);
    }

    public function deleteDashboard(User $user, string $key): void
    {
        $dashboards = $this->getAllDashboards($user);
        unset($dashboards[$key]);

        $this->repository->save($user, $dashboards);
    }

    public function getDisabledPortlets(User $user): array
    {
        $perspectiveCfg = Config::getRuntimePerspective($user);
        $dashboardCfg = $perspectiveCfg['dashboards'] ?? [];

        return $dashboardCfg['disabledPortlets'] ?? [];
    }

    /**
     * Gives every portlet without an id the next free one. Predefined dashboards can contain such portlets.
     */
    private function addMissingIds(array $positions): array
    {
        $lastId = max([0, ...array_column(array_merge(...$positions), 'id')]);

        foreach ($positions as &$column) {
            foreach ($column as &$portlet) {
                $portlet['id'] ??= ++$lastId;
            }
        }

        return $positions;
    }

    private function mergeWithPredefined(array $dashboards): array
    {
        $perspectiveCfg = Config::getRuntimePerspective();
        $dashboardCfg = $perspectiveCfg['dashboards'] ?? [];
        $predefined = $dashboardCfg['predefined'] ?? [];

        if (empty($dashboards)) {
            return $predefined;
        }

        foreach ($predefined as $key => $dashboard) {
            if (!isset($dashboards[$key])) {
                $dashboards[$key] = $dashboard;
            }
        }

        return $dashboards;
    }
}
