<?php

namespace App\Services\AI\Schemas;

class ProductRecommendationSchema
{
    public static function getSchema(): string
    {
        $schema = json_encode([
            'type' => 'object',
            'properties' => [
                'recommendations' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'product_id' => [
                                'type' => 'integer',
                                'description' => 'The product ID to recommend',
                            ],
                            'score' => [
                                'type' => 'number',
                                'minimum' => 0,
                                'maximum' => 1,
                                'description' => 'Recommendation confidence score (0-1)',
                            ],
                            'reason' => [
                                'type' => 'string',
                                'description' => 'Brief explanation for why this product is recommended',
                            ],
                        ],
                        'required' => ['product_id', 'score', 'reason'],
                    ],
                ],
                'metadata' => [
                    'type' => 'object',
                    'properties' => [
                        'strategy' => [
                            'type' => 'string',
                            'description' => 'The recommendation strategy used',
                        ],
                        'confidence' => [
                            'type' => 'number',
                            'description' => 'Overall confidence in recommendations',
                        ],
                    ],
                ],
            ],
            'required' => ['recommendations'],
        ], JSON_PRETTY_PRINT);

        return $schema ?: '{}';
    }

    public static function getPromptTemplate(): string
    {
        return "You are an AI product recommendation expert for an e-commerce platform.
Analyze the provided user data and recommend products that would be most relevant.

Consider these factors:
1. User's browsing history and interaction patterns
2. Previous purchase behavior and preferences
3. Product relationships and complementary items
4. Seasonal trends and popularity
5. Price range preferences
6. Category preferences

Provide recommendations with confidence scores and clear reasoning.
Return the response as valid JSON matching the provided schema.";
    }
}
