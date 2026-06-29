<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\FeatureSet\NeosLegacy\WorkspaceFeatureSet;

use Neos\Flow\Annotations as Flow;
use Neos\ContentRepository\Domain\Repository\WorkspaceRepository;
use Neos\ContentRepository\Domain\Service\PublishingServiceInterface;
use SJS\Flow\MCP\Domain\Connection\ServerContext;
use SJS\Flow\MCP\Domain\MCP\Tool;
use SJS\Flow\MCP\Domain\MCP\Tool\Annotations;
use SJS\Flow\MCP\Domain\MCP\Tool\Content;
use SJS\Flow\MCP\Domain\MCP\ToolConstructor;
use SJS\Flow\MCP\FeatureSet\FeatureSetInterface;
use SJS\Flow\MCP\JsonSchema\ObjectSchema;
use SJS\Flow\MCP\JsonSchema\StringSchema;

class PublishWorkspaceTool extends Tool implements ToolConstructor
{
    #[Flow\Inject]
    protected WorkspaceRepository $workspaceRepository;

    #[Flow\Inject]
    protected PublishingServiceInterface $publishingService;

    public function __construct(FeatureSetInterface $featureSet)
    {
        parent::__construct(
            name: 'publish_workspace',
            description: 'Publishes all changes in a workspace to its base workspace (e.g. live).',
            inputSchema: new ObjectSchema(properties: [
                'name' => (new StringSchema(description: 'technical name of the workspace to publish'))->required(),
            ]),
            annotations: new Annotations(
                title: 'Publish Workspace'
            ),
            featureSet: $featureSet
        );
    }

    /**
     * @param array<string,mixed> $input
     */
    public function run(ServerContext $serverContext, array $input): Content
    {
        $workspaceName = $input['name'] ?? '';
        if ($workspaceName === '') {
            throw new \InvalidArgumentException('Workspace name is required');
        }

        $workspace = $this->workspaceRepository->findOneByName($workspaceName);
        if ($workspace === null) {
            throw new \InvalidArgumentException("Workspace '{$workspaceName}' not found");
        }

        $targetWorkspace = $workspace->getBaseWorkspace();
        if ($targetWorkspace === null) {
            throw new \InvalidArgumentException("Workspace '{$workspaceName}' has no base workspace to publish to");
        }

        $this->publishingService->publishNodes(
            $this->publishingService->getUnpublishedNodes($workspace),
            $targetWorkspace
        );

        return Content::text("Workspace '{$workspaceName}' published successfully.");
    }
}
