<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\FeatureSet\NeosLegacy\DimensionFeatureSet;

use Neos\Flow\Annotations as Flow;
use Neos\ContentRepository\Domain\Service\ContentDimensionPresetSourceInterface;
use SJS\Flow\MCP\Domain\Connection\ServerContext;
use SJS\Flow\MCP\Domain\MCP\Tool;
use SJS\Flow\MCP\Domain\MCP\Tool\Annotations;
use SJS\Flow\MCP\Domain\MCP\Tool\Content;
use SJS\Flow\MCP\Domain\MCP\ToolConstructor;
use SJS\Flow\MCP\FeatureSet\FeatureSetInterface;
use SJS\Flow\MCP\JsonSchema\ObjectSchema;

class ListDimensionsTool extends Tool implements ToolConstructor
{
    #[Flow\Inject]
    protected ContentDimensionPresetSourceInterface $contentDimensionPresetSource;

    public function __construct(FeatureSetInterface $featureSet)
    {
        parent::__construct(
            name: 'list_dimensions',
            description: 'Lists all content dimensions and their values configured in the content repository',
            inputSchema: new ObjectSchema(),
            annotations: new Annotations(
                title: 'List Dimensions',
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
        $allPresets = $this->contentDimensionPresetSource->getAllPresets();

        $dimensions = [];
        foreach ($allPresets as $dimensionName => $dimensionConfig) {
            $values = [];
            foreach ($dimensionConfig['presets'] ?? [] as $presetName => $presetConfig) {
                $values[] = [
                    'value' => $presetConfig['values'][0] ?? $presetName,
                    'label' => $presetConfig['label'] ?? $presetName,
                    'uriSegment' => $presetConfig['uriSegment'] ?? $presetName,
                    'default' => ($allPresets[$dimensionName]['defaultPreset'] ?? null) === $presetName,
                ];
            }
            $dimensions[$dimensionName] = [
                'label' => $dimensionConfig['label'] ?? $dimensionName,
                'values' => $values,
                'defaultPreset' => $dimensionConfig['defaultPreset'] ?? null,
            ];
        }

        return Content::structuredWithFallback($dimensions);
    }
}
