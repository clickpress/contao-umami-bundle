<?php

declare(strict_types=1);

namespace Clickpress\ContaoUmamiBundle\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Routing\ResponseContext\Csp\CspHandler;
use Contao\CoreBundle\Routing\ResponseContext\ResponseContextAccessor;
use Contao\PageModel;

#[AsHook('modifyFrontendPage')]
class ContaoUmamiListener
{
    public function __construct(private readonly ResponseContextAccessor $responseContextAccessor)
    {
    }

    public function __invoke(string $buffer, string $templateName): string
    {
        if (!str_starts_with($templateName, 'fe_')) {
            return $buffer;
        }

        global $objPage;
        $objRootPage = PageModel::findByPk($objPage->rootId);

        if (null === $objRootPage) {
            return $buffer;
        }

        $umamiId = trim((string) $objRootPage->umami_id);
        $umamiUrl = rtrim(trim((string) $objRootPage->umami_url), '/');

        // Only inject the script if both the website ID and the URL are set
        if ('' === $umamiId || '' === $umamiUrl) {
            return $buffer;
        }

        if (!str_starts_with($umamiUrl, 'http')) {
            $umamiUrl = 'https://' . $umamiUrl;
        }

        $responseContext = $this->responseContextAccessor->getResponseContext();

        if ($responseContext?->has(CspHandler::class)) {
            /** @var CspHandler $csp */
            $cspHandler = $responseContext->get(CspHandler::class);

            $cspHandler->addSource('script-src', $umamiUrl);
            $cspHandler->addSource('connect-src', $umamiUrl);
        }

        $html = sprintf(
            '<script defer src="%s/script.js" data-website-id="%s"></script>',
            htmlspecialchars($umamiUrl, ENT_QUOTES),
            htmlspecialchars($umamiId, ENT_QUOTES)
        );

        return preg_replace('/(<head>)/s', "$1\n$html", $buffer);
    }
}
