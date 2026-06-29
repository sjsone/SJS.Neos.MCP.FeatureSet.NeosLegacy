<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\FeatureSet\NeosLegacy\WorkspaceFeatureSet;

use Neos\Flow\Annotations as Flow;
use Neos\ContentRepository\Domain\Repository\WorkspaceRepository;
use Neos\ContentRepository\Domain\Model\Workspace;
use Psr\Log\LoggerInterface;
use SJS\Flow\MCP\Domain\Connection\ServerContext;
use SJS\Flow\MCP\Domain\MCP\Tool;
use SJS\Flow\MCP\Domain\MCP\Tool\Annotations;
use SJS\Flow\MCP\Domain\MCP\Tool\Content;
use SJS\Flow\MCP\Domain\MCP\ToolConstructor;
use SJS\Flow\MCP\FeatureSet\FeatureSetInterface;
use SJS\Flow\MCP\JsonSchema\ObjectSchema;
use SJS\Flow\MCP\JsonSchema\StringSchema;

class CreateWorkspaceTool extends Tool implements ToolConstructor
{
    #[Flow\Inject]
    protected WorkspaceRepository $workspaceRepository;

    #[Flow\Inject]
    protected LoggerInterface $logger;

    public function __construct(FeatureSetInterface $featureSet)
    {
        parent::__construct(
            name: 'create_workspace',
            description: 'Creates a workspace',
            inputSchema: new ObjectSchema(properties: [
                'name' => (new StringSchema(description: 'technical name of the new workspace'))->required(),
                'title' => (new StringSchema(description: 'visible title of the new workspace'))->required(),
                'description' => (new StringSchema(description: 'description of the new workspace')),
            ]),
            annotations: new Annotations(
                title: 'Create Workspace'
            ),
            featureSet: $featureSet,
        );
    }

    /**
     * @param array<string,mixed> $input
     */
    public function run(ServerContext $serverContext, array $input): Content
    {
        $workspaceName = $input['name'] ?? '';
        $workspaceTitle = $input['title'] ?? '';
        $workspaceDescription = $input['description'] ?? '';

        if ($workspaceName === '') {
            throw new \InvalidArgumentException('Workspace name is required');
        }
        if ($workspaceTitle === '') {
            throw new \InvalidArgumentException('Workspace title is required');
        }

        // Check for unique name
        $uniqueName = $workspaceName;
        $existing = $this->workspaceRepository->findOneByName($uniqueName);
        if ($existing !== null) {
            $uniqueName = $workspaceName . '-' . \uniqid();
        }

        $liveWorkspace = $this->workspaceRepository->findOneByName('live');
        if ($liveWorkspace === null) {
            throw new \InvalidArgumentException('Live workspace not found');
        }

        $workspace = new Workspace($uniqueName, $liveWorkspace);
        $this->workspaceRepository->add($workspace);

        $message = 'Workspace created successfully.';
        if ($uniqueName !== $workspaceName) {
            $message .= " But the name has been changed to '{$uniqueName}' because {$workspaceName} already existed.";
        }

        return Content::structuredWithFallback([
            'status' => 'success',
            'message' => $message,
            'workspace_name' => $uniqueName,
        ]);
    }
}
