<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\FeatureSet\NeosLegacy\WorkspaceFeatureSet;

use Neos\Flow\Annotations as Flow;
use Neos\ContentRepository\Domain\Repository\WorkspaceRepository;
use SJS\Flow\MCP\Domain\Connection\ServerContext;
use SJS\Flow\MCP\Domain\MCP\Tool;
use SJS\Flow\MCP\Domain\MCP\Tool\Annotations;
use SJS\Flow\MCP\Domain\MCP\Tool\Content;
use SJS\Flow\MCP\Domain\MCP\ToolConstructor;
use SJS\Flow\MCP\FeatureSet\FeatureSetInterface;
use SJS\Flow\MCP\JsonSchema\ObjectSchema;

class ListWorkspacesTool extends Tool implements ToolConstructor
{
    #[Flow\Inject]
    protected WorkspaceRepository $workspaceRepository;

    public function __construct(FeatureSetInterface $featureSet)
    {
        parent::__construct(
            name: 'list_workspaces',
            description: 'Lists all workspaces with metadata',
            inputSchema: new ObjectSchema(),
            annotations: new Annotations(
                title: 'List Workspaces',
                readOnlyHint: true
            ),
            featureSet: $featureSet
        );
    }

    /**
     * @param array<string,mixed> $input
     */
    public function run(ServerContext $serverContext, array $input): Content
    {
        $workspaces = [];
        foreach ($this->workspaceRepository->findAll() as $workspace) {
            $workspaces[$workspace->getName()] = [
                'name' => $workspace->getName(),
                'title' => $workspace->getTitle(),
                'description' => $workspace->getDescription(),
                'baseWorkspaceName' => $workspace->getBaseWorkspace()?->getName(),
                'isPrivate' => \str_starts_with($workspace->getName(), 'user-') || \str_starts_with($workspace->getName(), 'personal-'),
            ];
        }

        return Content::structuredWithFallback($workspaces);
    }
}
