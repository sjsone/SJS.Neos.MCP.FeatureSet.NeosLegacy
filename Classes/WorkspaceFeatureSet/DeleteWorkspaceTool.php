<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\FeatureSet\NeosLegacy\WorkspaceFeatureSet;

use Neos\Flow\Annotations as Flow;
use Neos\ContentRepository\Domain\Repository\WorkspaceRepository;
use Psr\Log\LoggerInterface;
use SJS\Flow\MCP\Domain\Connection\ServerContext;
use SJS\Flow\MCP\Domain\MCP\Tool;
use SJS\Flow\MCP\Domain\MCP\Tool\Annotations;
use SJS\Flow\MCP\Domain\MCP\Tool\Content;
use SJS\Flow\MCP\Domain\MCP\ToolConstructor;
use SJS\Flow\MCP\FeatureSet\FeatureSetInterface;
use SJS\Flow\MCP\JsonSchema\ObjectSchema;
use SJS\Flow\MCP\JsonSchema\StringSchema;

class DeleteWorkspaceTool extends Tool implements ToolConstructor
{
    #[Flow\Inject]
    protected WorkspaceRepository $workspaceRepository;

    #[Flow\Inject]
    protected LoggerInterface $logger;

    public function __construct(FeatureSetInterface $featureSet)
    {
        parent::__construct(
            name: 'delete_workspace',
            description: 'Deletes a workspace',
            inputSchema: new ObjectSchema(properties: [
                'name' => (new StringSchema(description: 'technical name of the workspace to be deleted'))->required(),
            ]),
            annotations: new Annotations(
                title: 'Delete Workspace',
                destructiveHint: true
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

        if ($workspaceName === 'live') {
            throw new \InvalidArgumentException('Cannot delete the live workspace');
        }

        $workspace = $this->workspaceRepository->findOneByName($workspaceName);
        if ($workspace === null) {
            throw new \InvalidArgumentException("Workspace '{$workspaceName}' not found");
        }

        $this->workspaceRepository->remove($workspace);

        return Content::structuredWithFallback([
            'status' => 'success',
            'message' => "Workspace '{$workspaceName}' deleted successfully",
        ]);
    }
}
