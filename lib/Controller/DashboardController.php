<?php

declare(strict_types=1);

namespace OCA\AdminPage\Controller;

use DateTime;
use OCA\AdminPage\Service\AlertService;
use OCA\AdminPage\Service\CalendarService;
use OCA\AdminPage\Service\DeckService;
use OCA\AdminPage\Service\GeocodeService;
use OCA\AdminPage\Service\KpiService;
use OCA\AdminPage\Service\MemberHandoverService;
use OCA\AdminPage\Service\OrgOverviewService;
use OCA\AdminPage\Service\PublicTokenService;
use OCA\AdminPage\Service\SignatureService;
use OCA\AdminPage\Service\StorageMonitoringService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\Http\Client\IClientService;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

class DashboardController extends Controller {

    private IClientService $clientService;
    private IURLGenerator $urlGenerator;
    private DeckService $deckService;
    private AlertService $alertService;
    private CalendarService $calendarService;
    private GeocodeService $geocodeService;
    private KpiService $kpiService;
    private MemberHandoverService $memberHandoverService;
    private OrgOverviewService $orgOverviewService;
    private PublicTokenService $publicTokenService;
    private SignatureService $signatureService;
    private StorageMonitoringService $storageMonitoringService;
    private IUserSession $userSession;
    private LoggerInterface $logger;
    private IL10N $l;

    public function __construct(
        string $appName,
        IRequest $request,
        IClientService $clientService,
        IURLGenerator $urlGenerator,
        DeckService $deckService,
        AlertService $alertService,
        CalendarService $calendarService,
        GeocodeService $geocodeService,
        KpiService $kpiService,
        OrgOverviewService $orgOverviewService,
        PublicTokenService $publicTokenService,
        SignatureService $signatureService,
        StorageMonitoringService $storageMonitoringService,
        IUserSession $userSession,
        LoggerInterface $logger,
        IL10N $l,
        MemberHandoverService $memberHandoverService
    ) {
        parent::__construct($appName, $request);
        $this->clientService = $clientService;
        $this->urlGenerator = $urlGenerator;
        $this->deckService = $deckService;
        $this->alertService = $alertService;
        $this->calendarService = $calendarService;
        $this->geocodeService = $geocodeService;
        $this->kpiService = $kpiService;
        $this->orgOverviewService = $orgOverviewService;
        $this->publicTokenService = $publicTokenService;
        $this->signatureService = $signatureService;
        $this->storageMonitoringService = $storageMonitoringService;
        $this->userSession = $userSession;
        $this->logger = $logger;
        $this->l = $l;
        $this->memberHandoverService = $memberHandoverService;
    }

    /**
     * Error boundary: runs the handler and, on any exception, logs it
     * server-side and returns a sanitized JSON 500 instead of letting
     * Nextcloud serialize the full exception + stack trace into the
     * response body (which leaks internals to the browser).
     *
     * @param callable(): JSONResponse $handler
     */
    private function guard(callable $handler): JSONResponse {
        try {
            return $handler();
        } catch (\Throwable $e) {
            $this->logger->error('adminpage request failed: ' . $e->getMessage(), [
                'exception' => $e,
                'app' => 'adminpage',
            ]);
            return new JSONResponse(
                [
                    'error' => 'internal',
                    'message' => $this->l->t('Something went wrong loading this data. Please try again in a moment.'),
                ],
                Http::STATUS_INTERNAL_SERVER_ERROR,
            );
        }
    }

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     *
     * @return JSONResponse
     */
    public function getData(): JSONResponse {
        return $this->guard(function () {
        // Resolve current user → org
        $user = $this->userSession->getUser();
        $uid  = $user ? $user->getUID() : '';
        $orgId = $this->orgOverviewService->resolveOrgId($uid);

        // No associated organization → return empty state
        if ($orgId === null) {
            return new JSONResponse([
                'orgOverview' => null,
                'kpis' => [],
                'alerts' => ['summary' => [], 'overdueTasks' => [], 'unassignedTasks' => [], 'noDueDateTasks' => [], 'stalledProjects' => [], 'zeroProgress' => [], 'pendingUpdates' => []],
                'projectProgress' => [],
                'memberPerformance' => [],
                'taskDelayProjects' => [],
                'taskCompletionProjects' => [],
                'performanceDetails' => null,
                'projectDetails' => [],
                'projectSignatures' => (object)[],
            ]);
        }

        // All services scoped to the resolved orgId
        $orgOverview = $this->orgOverviewService->getOrgOverview($uid);
        $perfData    = $this->deckService->getProjectPerformanceData($orgId);

        $projectDetails = $this->deckService->getProjectDetailsList($orgId);

        $data = [
            // Organization overview (profile, subscription, members, projects, usage)
            'orgOverview' => $orgOverview,

            // KPI strip (Operational, Subscription, Team)
            'kpis' => $this->kpiService->getKpis($orgId),

            // Alerts (overdue, unassigned, no due date, stalled, zero progress)
            'alerts' => $this->alertService->getAlerts($orgId),

            // Project Performance Analytics (live from Deck DB)
            'projectProgress'          => $perfData['projectProgress'],
            'memberPerformance'        => $perfData['memberPerformance'],
            'taskDelayProjects'        => $perfData['taskDelayProjects'],
            'taskCompletionProjects'   => $perfData['taskCompletionProjects'],

            // Drill-down detail for perf tiles
            'performanceDetails' => $this->deckService->getPerformanceDetails($orgId),

            // Per-project detail data (includes embedded task list)
            'projectDetails' => $projectDetails,

            // projectId => documents waiting on THIS user's signature. Keyed by
            // project so the task browser can look its own up; cast to object so
            // an empty map serializes as {} rather than [].
            'projectSignatures' => (object)$this->signatureService->getPendingByProject(
                array_map('intval', array_column($projectDetails, 'id')),
                $uid
            ),
        ];

        return new JSONResponse($data);
        });
    }

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     */
    public function getStorage(bool $refresh = false): JSONResponse {
        return $this->guard(function () use ($refresh) {
            $user = $this->userSession->getUser();
            $orgId = $user === null ? null : $this->orgOverviewService->resolveOrgId($user->getUID());
            if ($orgId === null) {
                return new JSONResponse([
                    'error' => 'forbidden',
                    'message' => $this->l->t('Organization administrator access is required.'),
                ], Http::STATUS_FORBIDDEN);
            }

            return new JSONResponse($this->storageMonitoringService->getOrganizationStorage($orgId, $refresh));
        });
    }

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     *
     * @param bool $done
     * @return JSONResponse
     */
    public function getUpcomingTasks(bool $done = false): JSONResponse {
        try {
            $relative = "/ocs/v2.php/apps/deck/api/v1.0/overview/upcoming?done=" . ($done ? "true" : "false");
            $url = $this->urlGenerator->getAbsoluteURL($relative);

            $cookies = $this->request->getHeader('Cookie');

            $client = $this->clientService->newClient();
            $response = $client->get($url, [
                'headers' => [
                    'OCS-APIRequest' => 'true',
                    'Accept' => 'application/json',
                    'Cookie' => $cookies,
                ],
            ]);

            $data = json_decode($response->getBody(), true);
            return new JSONResponse($data);
        } catch (\Throwable $e) {
            $this->logger->error('adminpage getUpcomingTasks failed: ' . $e->getMessage(), [
                'exception' => $e,
                'app' => 'adminpage',
            ]);
            return new JSONResponse([
                'error' => 'internal',
                'message' => $this->l->t('Could not load upcoming tasks.'),
            ], 500);
        }
    }

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     *
     * @return JSONResponse
     */
    public function getUpcomingEvents(): JSONResponse {
        return $this->guard(function () {
            $user = $this->userSession->getUser();
            $uid  = $user ? $user->getUID() : '';
            $orgId = $this->orgOverviewService->resolveOrgId($uid);

            if ($orgId === null) {
                return new JSONResponse(['events' => []]);
            }

            return new JSONResponse([
                'events' => $this->calendarService->getUpcomingEvents($orgId),
            ]);
        });
    }

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     *
     * @param int $projectId
     * @return JSONResponse
     */
    public function getProjectGeocode(int $projectId): JSONResponse {
        return $this->guard(function () use ($projectId) {
        $user = $this->userSession->getUser();
        $uid  = $user ? $user->getUID() : '';
        $orgId = $this->orgOverviewService->resolveOrgId($uid);
        if ($orgId === null) {
            return new JSONResponse(['error' => 'no_org'], 403);
        }

        $result = $this->geocodeService->geocodeProject($orgId, $projectId);

        switch ($result['status']) {
            case 'no_org_match':
                return new JSONResponse(['error' => 'not_in_org'], 403);
            case 'no_address':
                return new JSONResponse(['reason' => 'no_address'], 404);
            case 'not_found':
                return new JSONResponse(['reason' => 'not_found'], 404);
            case 'unavailable':
                return new JSONResponse(['error' => 'geocoding_unavailable'], 503);
            case 'ok':
                return new JSONResponse([
                    'lat'         => $result['lat'],
                    'lng'         => $result['lng'],
                    'displayName' => $result['displayName'] ?? null,
                    'source'      => $result['source'] ?? 'nominatim',
                    'fromCache'   => $result['fromCache'] ?? false,
                ]);
            default:
                return new JSONResponse(['error' => 'internal'], 500);
        }
        });
    }

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     *
     * @return JSONResponse
     */
    public function getProjectGeocodes(): JSONResponse {
        return $this->guard(function () {
            $user = $this->userSession->getUser();
            $uid  = $user ? $user->getUID() : '';
            $orgId = $this->orgOverviewService->resolveOrgId($uid);
            if ($orgId === null) {
                return new JSONResponse(['error' => 'no_org'], 403);
            }
            $result = $this->geocodeService->geocodeOrgProjects($orgId);
            return new JSONResponse([
                'projects'          => $result['projects'],
                'geocodingInFlight' => $result['geocodingInFlight'],
            ]);
        });
    }

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     */
    public function listPublicLinks(): JSONResponse {
        $uid = $this->userSession->getUser()->getUID();
        $orgId = $this->orgOverviewService->resolveOrgId($uid);

        if ($orgId === null) {
            return new JSONResponse(['error' => $this->l->t('No organization found')], 404);
        }

        $links = $this->publicTokenService->listTokens($orgId);
        return new JSONResponse($links);
    }

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     */
    public function createPublicLink(): JSONResponse {
        $uid = $this->userSession->getUser()->getUID();
        $orgId = $this->orgOverviewService->resolveOrgId($uid);

        if ($orgId === null) {
            return new JSONResponse(['error' => $this->l->t('No organization found')], 404);
        }

        $label = $this->request->getParam('label', null);
        $expiresAtStr = $this->request->getParam('expiresAt', null);

        $expiresAt = null;
        if ($expiresAtStr) {
            try {
                $expiresAt = new DateTime($expiresAtStr);
            } catch (\Exception $e) {
                return new JSONResponse(['error' => $this->l->t('Invalid date format')], 400);
            }
        }

        $link = $this->publicTokenService->createToken($orgId, $uid, $label, $expiresAt);
        return new JSONResponse($link, 201);
    }

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     */
    public function revokePublicLink(int $id): JSONResponse {
        $orgId = $this->callerOrgId();
        if ($orgId === null) {
            return new JSONResponse(['error' => $this->l->t('No organization found')], 404);
        }
        if (!$this->publicTokenService->revokeToken($id, $orgId)) {
            return new JSONResponse(['error' => $this->l->t('Link not found')], 404);
        }
        return new JSONResponse(['status' => 'revoked']);
    }

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     */
    public function deletePublicLink(int $id): JSONResponse {
        $orgId = $this->callerOrgId();
        if ($orgId === null) {
            return new JSONResponse(['error' => $this->l->t('No organization found')], 404);
        }
        if (!$this->publicTokenService->deleteToken($id, $orgId)) {
            return new JSONResponse(['error' => $this->l->t('Link not found')], 404);
        }
        return new JSONResponse(['status' => 'deleted']);
    }

    /**
     * The organization the signed-in caller administers, or null.
     *
     * resolveOrgId() only matches a membership row with role = 'admin', so this
     * is the org-admin check as well as the scope. These actions carry
     * @NoAdminRequired, which lets any signed-in account reach them, and the id
     * they act on arrives in the request -- deriving the organization from the
     * session, never from a parameter, is what keeps one organization out of
     * another's links.
     */
    private function callerOrgId(): ?int {
        $user = $this->userSession->getUser();
        if ($user === null) {
            return null;
        }
        return $this->orgOverviewService->resolveOrgId($user->getUID());
    }

    /**
     * What handing over one member's work would move, read-only. Both members
     * must belong to the caller's organization; target is optional (without
     * it the preview cannot say which projects the target is already in).
     *
     * @NoAdminRequired
     * @NoCSRFRequired
     */
    public function getMemberHandoverPreview(string $userId, string $target = ''): JSONResponse {
        return $this->guard(function () use ($userId, $target) {
            $orgId = $this->callerOrgId();
            if ($orgId === null) {
                return new JSONResponse(['error' => 'no_org'], 403);
            }
            $target = trim($target);
            if (!$this->memberHandoverService->isMember($orgId, $userId)
                || ($target !== '' && !$this->memberHandoverService->isMember($orgId, $target))) {
                return new JSONResponse(['error' => 'not_in_org'], 404);
            }
            return new JSONResponse($this->memberHandoverService->preview($orgId, $userId, $target === '' ? null : $target));
        });
    }

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     */
    public function getBackupJobs(): JSONResponse {
        try {
            $user = $this->userSession->getUser();
            $uid = $user ? $user->getUID() : '';

            $relative = '/ocs/v2.php/apps/organization/backups/jobs/my-organization';
            $url = $this->urlGenerator->getAbsoluteURL($relative);

            $cookies = $this->request->getHeader('Cookie');

            $client = $this->clientService->newClient();
            $response = $client->get($url, [
                'headers' => [
                    'OCS-APIRequest' => 'true',
                    'Accept' => 'application/json',
                    'Cookie' => $cookies,
                ],
            ]);

            $data = json_decode($response->getBody(), true);
            return new JSONResponse($data);
        } catch (\Throwable $e) {
            $this->logger->error('adminpage getBackupJobs failed: ' . $e->getMessage(), [
                'exception' => $e,
                'app' => 'adminpage',
            ]);
            return new JSONResponse([
                'error' => 'internal',
                'message' => $this->l->t('Could not load backup jobs.'),
            ], 500);
        }
    }
}
