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

class ListDimensionCombinationsTool extends Tool implements ToolConstructor
{
    #[Flow\Inject]
    protected ContentDimensionPresetSourceInterface $contentDimensionPresetSource;

    public function __construct(FeatureSetInterface $featureSet)
    {
        parent::__construct(
            name: 'list_dimension_combinations',
            description: 'Lists all allowed dimension preset combinations per the content repository configuration',
            inputSchema: new ObjectSchema(),
            annotations: new Annotations(
                title: 'List Dimension Combinations',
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

        // Build the default combination
        $defaultCombination = [];
        foreach ($allPresets as $dimensionName => $dimensionConfig) {
            $defaultPreset = $dimensionConfig['defaultPreset'] ?? null;
            if ($defaultPreset !== null && isset($dimensionConfig['presets'][$defaultPreset])) {
                $defaultCombination[$dimensionName] = $defaultPreset;
            }
        }

        // Build all allowed combinations from preset configurations
        $allowedCombinations = $this->buildAllowedCombinations($allPresets);

        $result = [
            'default' => $defaultCombination,
            'allowedCombinations' => $allowedCombinations,
        ];

        return Content::structuredWithFallback($result);
    }

    /**
     * @param array<string, mixed> $allPresets
     * @return array<int, array<string, string>>
     */
    private function buildAllowedCombinations(array $allPresets): array
    {
        $combinations = [[]];

        foreach ($allPresets as $dimensionName => $dimensionConfig) {
            $newCombinations = [];
            $presets = $dimensionConfig['presets'] ?? [];

            foreach ($combinations as $combination) {
                foreach ($presets as $presetName => $presetConfig) {
                    $newCombination = $combination;
                    $newCombination[$dimensionName] = $presetName;
                    $newCombinations[] = $newCombination;
                }
            }

            $combinations = $newCombinations;
        }

        return $combinations;
    }
}
