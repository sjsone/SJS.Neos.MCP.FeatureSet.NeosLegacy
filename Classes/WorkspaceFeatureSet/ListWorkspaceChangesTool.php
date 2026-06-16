<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\FeatureSet\NeosLegacy\WorkspaceFeatureSet;

use Neos\Flow\Annotations as Flow;
use Neos\ContentRepository\Domain\Model\NodeInterface;
use Neos\ContentRepository\Domain\Service\ContextFactoryInterface;
use SJS\Flow\MCP\Domain\Connection\ServerContext;
use SJS\Flow\MCP\Domain\MCP\Tool;
use SJS\Flow\MCP\Domain\MCP\Tool\Annotations;
use SJS\Flow\MCP\Domain\MCP\Tool\Content;
use SJS\Flow\MCP\Domain\MCP\ToolConstructor;
use SJS\Flow\MCP\FeatureSet\FeatureSetInterface;
use SJS\Flow\MCP\JsonSchema\ObjectSchema;
use SJS\Flow\MCP\JsonSchema\StringSchema;

class ListWorkspaceChangesTool extends Tool implements ToolConstructor
{
    #[Flow\Inject]
    protected ContextFactoryInterface $contextFactory;

    public function __construct(FeatureSetInterface $featureSet)
    {
        parent::__construct(
            name: 'list_workspace_changes',
            description: 'Lists all pending changes in a workspace by comparing it with its base workspace (e.g. live).',
            inputSchema: new ObjectSchema(properties: [
                'name' => (new StringSchema(description: 'technical name of the workspace'))->required(),
            ]),
            featureSet: $featureSet,
            annotations: new Annotations(
                title: 'List Workspace Changes',
                readOnlyHint: true
            )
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

        $context = $this->contextFactory->create([
            'workspaceName' => $workspaceName,
            'invisibleContentShown' => true,
            'removedContentShown' => true,
        ]);

        $rootNode = $context->getRootNode();
        if ($rootNode === null) {
            return Content::structuredWithFallback(['changes' => [], 'message' => 'Could not access workspace root']);
        }

        $changes = [];
        $this->collectChanges($rootNode, $context, $changes);

        return Content::structuredWithFallback(\array_values($changes));
    }

    /**
     * @param array<int, array<string, mixed>> $changes
     */
    private function collectChanges(NodeInterface $node, \Neos\ContentRepository\Domain\Service\Context $context, array &$changes): void
    {
        // Nodes in a non-live workspace that are different from live are pending changes
        if ($node->getWorkspace() !== null) {
            $changes[$node->getIdentifier()] = [
                'nodeIdentifier' => $node->getIdentifier(),
                'nodeTypeName' => $node->getNodeType()->getName(),
                'path' => $node->getPath(),
                'name' => $node->getName(),
            ];
        }

        foreach ($node->getChildNodes() as $childNode) {
            $this->collectChanges($childNode, $context, $changes);
        }
    }
}
