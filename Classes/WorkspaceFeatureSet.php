<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\FeatureSet\NeosLegacy;

use SJS\Flow\MCP\FeatureSet\AbstractFeatureSet;
use SJS\Neos\MCP\FeatureSet\NeosLegacy\WorkspaceFeatureSet\CreateWorkspaceTool;
use SJS\Neos\MCP\FeatureSet\NeosLegacy\WorkspaceFeatureSet\DeleteWorkspaceTool;
use SJS\Neos\MCP\FeatureSet\NeosLegacy\WorkspaceFeatureSet\ListWorkspacesTool;
use SJS\Neos\MCP\FeatureSet\NeosLegacy\WorkspaceFeatureSet\ListWorkspaceChangesTool;
use SJS\Neos\MCP\FeatureSet\NeosLegacy\WorkspaceFeatureSet\PublishWorkspaceTool;

class WorkspaceFeatureSet extends AbstractFeatureSet
{
    public function initialize(): void
    {
        $this->addTool(ListWorkspacesTool::class);
        $this->addTool(ListWorkspaceChangesTool::class);
        $this->addTool(CreateWorkspaceTool::class);
        $this->addTool(DeleteWorkspaceTool::class);
        $this->addTool(PublishWorkspaceTool::class);
    }
}
