<?php
declare(strict_types=1);

namespace PostNL\Shopware6\Controller\Api;

use PostNL\Shopware6\Facade\CredentialsFacade;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\CustomerCredentialsDTO;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route(defaults: ['_routeScope' => ['api']])]
class CredentialsController extends AbstractController
{
    public function __construct(
        protected CredentialsFacade $credentialsFacade,
        protected LoggerInterface   $logger
    ) {}

    #[Route(path: '/api/_action/postnl/credentials/test', name: 'api.action.postnl.credentials.test', defaults: ['auth_enabled' => true], methods: ['POST'])]
    public function test(Request $request): JsonResponse
    {
        $productionKey = $request->get('productionKey');
        $sandboxApiKey = $request->get('sandboxKey');
        $customerNumber = $request->get('customerNumber');
        $customerCode = $request->get('customerCode');

        $customerCredentials = new CustomerCredentialsDTO(
            customerNumber: $customerNumber,
            customerCode: $customerCode,
        );

        $results = $this->credentialsFacade->test($productionKey, $sandboxApiKey, $customerCredentials);

        $this->logger->info(
            "API key validated",
            [
                'results' => $results,
            ]
        );

        return $this->json($results);
    }
}
