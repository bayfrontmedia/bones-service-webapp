<?php /** @noinspection PhpPluralMixedCanBeReplacedWithArrayInspection */

/** @noinspection PhpUnused */

namespace Bayfront\BonesService\WebApp\Abstracts;

use Bayfront\Bones\Abstracts\Controller;
use Bayfront\BonesService\WebApp\Exceptions\WebAppServiceException;
use Bayfront\BonesService\WebApp\Interfaces\WebAppControllerInterface;
use Bayfront\BonesService\WebApp\WebAppService;
use Bayfront\HttpRequest\Request;
use Bayfront\HttpResponse\InvalidStatusCodeException;
use Bayfront\Veil\FileNotFoundException;

abstract class WebAppController extends Controller implements WebAppControllerInterface
{

    protected WebAppService $webAppService;

    public function __construct(WebAppService $webAppService)
    {

        $this->webAppService = $webAppService;

        parent::__construct($this->webAppService->events); // Fires the bones.controller event

        $this->webAppService->events->doEvent('webapp.controller', $this);

        if ($this->isPrivate()) {
            $this->webAppService->events->doEvent('webapp.controller.private', $this);
        } else {
            $this->webAppService->events->doEvent('webapp.controller.public', $this);
        }

    }

    /**
     * Get JSON body from request as array, or return empty array if not existing.
     *
     * @return array<mixed>
     */
    public function getJsonBody(): array
    {

        $body = json_decode(Request::getBody(), true);

        if (!$body || !is_array($body)) {
            return [];
        }

        return $body;

    }

    /**
     * Send web app response.
     *
     * - Filters data using the webapp.response.data filter
     * - Filters body using the webapp.response.body filter
     * - Triggers the webapp.response event
     *
     * @param string $veil_file (Path to file from base path, excluding file extension)
     * @param array<mixed> $data (Data to pass to view)
     * @param int $status_code (HTTP status code to send)
     * @param array<string, string> $headers (Key/value pairs of header values to send)
     * @return void
     * @throws WebAppServiceException
     */
    protected function respond(string $veil_file, array $data = [], int $status_code = 200, array $headers = []): void
    {

        try {

            $filtered_data = $this->webAppService->filters->doFilter('webapp.response.data', $data);

            $view = $this->webAppService->veil->getView($veil_file, is_array($filtered_data) ? $filtered_data : $data);

            $body = $this->webAppService->filters->doFilter('webapp.response.body', $view);

            $this->webAppService->response->setStatusCode($status_code)->setHeaders($headers)->setBody(is_scalar($body) ? (string)$body : $view);

            $this->webAppService->events->doEvent('webapp.response', $this->webAppService->response);

            $this->webAppService->response->send();

        } catch (FileNotFoundException|InvalidStatusCodeException $e) {
            throw new WebAppServiceException($e->getMessage(), $e->getCode(), $e);
        }

    }

}