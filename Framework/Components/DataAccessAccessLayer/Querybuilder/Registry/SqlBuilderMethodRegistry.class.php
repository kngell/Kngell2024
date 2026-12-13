<?php

declare(strict_types=1);

/**
 * COMPREHENSIVE BUILDER METHOD REGISTRY
 * Single source of truth for method → SQL concept mappings.
 */
final class SqlBuilderMethodRegistry
{
    private const METHOD_MAPPINGS = [
        // ====================================
        // WHERE CLAUSE METHODS
        // ====================================
        'where' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::EQUALS,
        ],
        'andWhere' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::EQUALS,
        ],
        'andWhereNot' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::NOT,
            'operator' => SqlOperator::NOT,
        ],
        'orWhere' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::OR,
            'operator' => SqlOperator::EQUALS,
        ],
        'xorWhere' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::XOR,
            'operator' => SqlOperator::EQUALS,
        ],
        'whereNot' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::NOT,
            'operator' => SqlOperator::NOT,
        ],
        'orWhereNot' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::OR_NOT,
            'operator' => SqlOperator::NOT,
        ],
        'xorWhereNot' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::XOR_NOT,
            'operator' => SqlOperator::NOT,
        ],

        // Comparison methods
        'whereColumn' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::EQUALS,
        ],
        'whereEqualTo' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::EQUALS,
        ],
        'whereNotEqualTo' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::NOT_EQUALS,
        ],
        'whereLessThan' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::LESS_THAN,
        ],
        'whereGreaterThan' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::GREATER_THAN,
        ],
        'whereLessOrEqualTo' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::LESS_THAN_OR_EQUAL,
        ],
        'whereGreaterOrEqualTo' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::GREATER_THAN_OR_EQUAL,
        ],

        // OR variants
        'orWhereEqualTo' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::OR,
            'operator' => SqlOperator::EQUALS,
        ],
        'orWhereNotEqualTo' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::OR,
            'operator' => SqlOperator::NOT_EQUALS,
        ],
        'orWhereLessThan' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::OR,
            'operator' => SqlOperator::LESS_THAN,
        ],
        'orWhereGreaterThan' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::OR,
            'operator' => SqlOperator::GREATER_THAN,
        ],

        // =========================================
        // PATTERN MATCHING METHODS
        // =========================================
        'whereLike' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::LIKE,
        ],
        'whereNotLike' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::NOT_LIKE,
        ],
        'whereILike' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::ILIKE,
        ],
        'whereRegexp' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::REGEXP,
        ],
        'whereNotRegexp' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::NOT_REGEXP,
        ],
        'orWhereLike' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::OR,
            'operator' => SqlOperator::LIKE,
        ],
        'orWhereNotLike' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::OR,
            'operator' => SqlOperator::NOT_LIKE,
        ],

        // =============================================
        // SET OPERATIONS METHODS
        // =============================================
        'whereIn' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::IN,
        ],
        'whereNotIn' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::NOT_IN,
        ],
        'whereBetween' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::BETWEEN,
        ],
        'whereNotBetween' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::NOT_BETWEEN,
        ],
        'whereExists' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::EXISTS,
        ],
        'whereNotExists' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::NOT_EXISTS,
        ],
        'whereAny' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::ANY,
        ],
        'whereSome' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::SOME,
        ],
        'whereAll' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::ALL,
        ],
        'orWhereIn' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::OR,
            'operator' => SqlOperator::IN,
        ],
        'orWhereNotIn' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::OR,
            'operator' => SqlOperator::NOT_IN,
        ],
        'orWhereBetween' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::OR,
            'operator' => SqlOperator::BETWEEN,
        ],
        'unionAll' => [
            'clause' => SqlClause::SELECT,
            'link' => null,
            'operator' => SqlOperator::UNION_ALL,
        ],

        // ==========================================
        // NULL OPERATIONS METHODS
        // ==========================================
        'when' => [
            'clause' => null,
            'link' => null,
            'operator' => SqlOperator::EQUALS,
        ],
        'whereNull' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::IS_NULL,
        ],
        'whereNotNull' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::IS_NOT_NULL,
        ],
        'whereTrue' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::IS_TRUE,
        ],
        'whereFalse' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::IS_FALSE,
        ],
        'orWhereNull' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::OR,
            'operator' => SqlOperator::IS_NULL,
        ],
        'orWhereNotNull' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::OR,
            'operator' => SqlOperator::IS_NOT_NULL,
        ],

        // ========================================
        // FROM/JOIN METHODS
        // ========================================
        'from' => [
            'clause' => SqlClause::FROM,
            'link' => null,
            'operator' => SqlOperator::EQUALS,
        ],
        'join' => [
            'clause' => SqlClause::FROM,
            'link' => null,
            'operator' => SqlOperator::EQUALS,
        ],
        'innerJoin' => [
            'clause' => SqlClause::FROM,
            'link' => null,
            'operator' => SqlOperator::EQUALS,
        ],
        'leftJoin' => [
            'clause' => SqlClause::FROM,
            'link' => null,
            'operator' => SqlOperator::EQUALS,
        ],
        'rightJoin' => [
            'clause' => SqlClause::FROM,
            'link' => null,
            'operator' => SqlOperator::EQUALS,
        ],
        'crossJoin' => [
            'clause' => SqlClause::FROM,
            'link' => null,
            'operator' => SqlOperator::EQUALS,
        ],
        'fullJoin' => [
            'clause' => SqlClause::FROM,
            'link' => null,
            'operator' => SqlOperator::EQUALS,
        ],
        'naturalJoin' => [
            'clause' => SqlClause::FROM,
            'link' => null,
            'operator' => SqlOperator::EQUALS,
        ],

        // Short form JOIN keywords
        'inner' => [
            'clause' => SqlClause::FROM,
            'link' => null,
            'operator' => SqlOperator::EQUALS,
        ],
        'left' => [
            'clause' => SqlClause::FROM,
            'link' => null,
            'operator' => SqlOperator::EQUALS,
        ],
        'right' => [
            'clause' => SqlClause::FROM,
            'link' => null,
            'operator' => SqlOperator::EQUALS,
        ],
        'cross' => [
            'clause' => SqlClause::FROM,
            'link' => null,
            'operator' => SqlOperator::EQUALS,
        ],
        'full' => [
            'clause' => SqlClause::FROM,
            'link' => null,
            'operator' => SqlOperator::EQUALS,
        ],
        'natural' => [
            'clause' => SqlClause::FROM,
            'link' => null,
            'operator' => SqlOperator::EQUALS,
        ],

        // ========================================
        // ON CONDITION METHODS
        // ========================================
        'on' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::ON,
            'operator' => SqlOperator::EQUALS,
        ],
        'onNot' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::ON_NOT,
            'operator' => SqlOperator::NOT,
        ],
        'andOn' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::EQUALS,
        ],
        'orOn' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::OR,
            'operator' => SqlOperator::EQUALS,
        ],
        'xorOn' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::XOR,
            'operator' => SqlOperator::EQUALS,
        ],
        'andOnNot' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::NOT,
            'operator' => SqlOperator::NOT,
        ],
        'orOnNot' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::OR_NOT,
            'operator' => SqlOperator::NOT,
        ],
        'xorOnNot' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::XOR_NOT,
            'operator' => SqlOperator::NOT,
        ],
        'onEqualTo' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::ON,
            'operator' => SqlOperator::EQUALS,
        ],
        'onNotEqualTo' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::ON,
            'operator' => SqlOperator::NOT_EQUALS,
        ],
        'onLessThan' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::ON,
            'operator' => SqlOperator::LESS_THAN,
        ],
        'onGreaterThan' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::ON,
            'operator' => SqlOperator::GREATER_THAN,
        ],
        'onLike' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::ON,
            'operator' => SqlOperator::LIKE,
        ],
        'onIn' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::ON,
            'operator' => SqlOperator::IN,
        ],
        'onBetween' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::ON,
            'operator' => SqlOperator::BETWEEN,
        ],
        'onNull' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::ON,
            'operator' => SqlOperator::IS_NULL,
        ],
        'onClosure' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::ON,
            'operator' => SqlOperator::EQUALS,
        ],
        'onValue' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::EQUALS,
        ],
        'orOnValue' => [
            'clause' => SqlClause::FROM,
            'link' => SqlConditionLink::OR,
            'operator' => SqlOperator::EQUALS,
        ],

        // ========================================
        // HAVING CLAUSE METHODS
        // ========================================
        'having' => [
            'clause' => SqlClause::HAVING,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::EQUALS,
        ],
        'andHaving' => [
            'clause' => SqlClause::HAVING,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::EQUALS,
        ],
        'orHaving' => [
            'clause' => SqlClause::HAVING,
            'link' => SqlConditionLink::OR,
            'operator' => SqlOperator::EQUALS,
        ],
        'xorHaving' => [
            'clause' => SqlClause::HAVING,
            'link' => SqlConditionLink::XOR,
            'operator' => SqlOperator::EQUALS,
        ],
        'havingNot' => [
            'clause' => SqlClause::HAVING,
            'link' => SqlConditionLink::NOT,
            'operator' => SqlOperator::NOT,
        ],
        'andHavingNot' => [
            'clause' => SqlClause::HAVING,
            'link' => SqlConditionLink::NOT,
            'operator' => SqlOperator::NOT,
        ],
        'orHavingNot' => [
            'clause' => SqlClause::HAVING,
            'link' => SqlConditionLink::OR_NOT,
            'operator' => SqlOperator::NOT,
        ],
        'xorHavingNot' => [
            'clause' => SqlClause::HAVING,
            'link' => SqlConditionLink::XOR_NOT,
            'operator' => SqlOperator::NOT,
        ],
        'havingEqualTo' => [
            'clause' => SqlClause::HAVING,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::EQUALS,
        ],
        'havingGreaterThan' => [
            'clause' => SqlClause::HAVING,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::GREATER_THAN,
        ],
        'havingLessThan' => [
            'clause' => SqlClause::HAVING,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::LESS_THAN,
        ],
        'havingIn' => [
            'clause' => SqlClause::HAVING,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::IN,
        ],
        'havingLike' => [
            'clause' => SqlClause::HAVING,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::LIKE,
        ],

        // ========================================
        // EXPRESSION/OPERATION METHODS (for SELECT, SET, etc.)
        // ========================================
        'add' => [
            'clause' => SqlClause::SELECT,
            'link' => null,
            'operator' => SqlOperator::ADD,
        ],
        'subtract' => [
            'clause' => SqlClause::SELECT,
            'link' => null,
            'operator' => SqlOperator::SUBTRACT,
        ],
        'multiply' => [
            'clause' => SqlClause::SELECT,
            'link' => null,
            'operator' => SqlOperator::MULTIPLY,
        ],
        'divide' => [
            'clause' => SqlClause::SELECT,
            'link' => null,
            'operator' => SqlOperator::DIVIDE,
        ],
        'modulo' => [
            'clause' => SqlClause::SELECT,
            'link' => null,
            'operator' => SqlOperator::MODULO,
        ],
        'bitwiseAnd' => [
            'clause' => SqlClause::SELECT,
            'link' => null,
            'operator' => SqlOperator::BITWISE_AND,
        ],
        'bitwiseOr' => [
            'clause' => SqlClause::SELECT,
            'link' => null,
            'operator' => SqlOperator::BITWISE_OR,
        ],
        'bitwiseXor' => [
            'clause' => SqlClause::SELECT,
            'link' => null,
            'operator' => SqlOperator::BITWISE_XOR,
        ],
        'bitwiseNot' => [
            'clause' => SqlClause::SELECT,
            'link' => null,
            'operator' => SqlOperator::BITWISE_NOT,
        ],
        'concat' => [
            'clause' => SqlClause::SELECT,
            'link' => null,
            'operator' => SqlOperator::CONCAT,
        ],
        'jsonExtract' => [
            'clause' => SqlClause::SELECT,
            'link' => null,
            'operator' => SqlOperator::JSON_EXTRACT,
        ],
        'jsonExtractText' => [
            'clause' => SqlClause::SELECT,
            'link' => null,
            'operator' => SqlOperator::JSON_EXTRACT_TEXT,
        ],
        'jsonContains' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::JSON_CONTAINS,
        ],
        'jsonHasKey' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::JSON_HAS_KEY,
        ],
        'arrayContains' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::ARRAY_CONTAINS,
        ],
        'arrayOverlap' => [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::ARRAY_OVERLAP,
        ],

        // Insert Clauses
        'into' => [
            'clause' => SqlClause::INTO,
            'link' => null,
            'operator' => null,
        ],
        'values' => [
            'clause' => SqlClause::VALUES,
            'link' => null,
            'operator' => null,
        ],

        // Update Clauses
        'set' => [
            'clause' => SqlClause::SET,
            'link' => null,
            'operator' => SqlOperator::EQUALS,
        ],
    ];

    // ========================================
    // PUBLIC API - Method Classification
    // ========================================

    public static function getMapping(string $method): array
    {
        if (isset(self::METHOD_MAPPINGS[$method])) {
            return self::METHOD_MAPPINGS[$method];
        }

        $lower = strtolower($method);
        foreach (self::METHOD_MAPPINGS as $key => $mapping) {
            if (strtolower($key) === $lower) {
                return $mapping;
            }
        }

        return [
            'clause' => SqlClause::WHERE,
            'link' => SqlConditionLink::AND,
            'operator' => SqlOperator::EQUALS,
        ];
    }

    public static function getClauseContext(string $method): SqlClause
    {
        if ($method === 'when') {
            return SqlKeyword::WHEN->toSqlClause();
        }

        return self::getMapping($method)['clause'];
    }

    public static function getLogicalLink(string $method): ?SqlConditionLink
    {
        return self::getMapping($method)['link'];
    }

    public static function getDefaultOperator(string $method): ?SqlOperator
    {
        return self::getMapping($method)['operator'];
    }

    public static function isValidMethod(string $method): bool
    {
        if (array_key_exists($method, self::METHOD_MAPPINGS)) {
            return true;
        }

        $lower = strtolower($method);
        foreach (array_keys(self::METHOD_MAPPINGS) as $key) {
            if (strtolower($key) === $lower) {
                return true;
            }
        }

        return false;
    }

    // ========================================
    // JOIN/ON CLASSIFICATION METHODS
    // ========================================

    public static function isJoinMethod(string $method): bool
    {
        $mapping = self::getMapping($method);

        return $mapping['clause'] === SqlClause::FROM
            && $mapping['link'] === null
            && $method !== 'from';
    }

    public static function isOnMethod(string $method): bool
    {
        $mapping = self::getMapping($method);

        return $mapping['clause'] === SqlClause::FROM
            && $mapping['link'] instanceof SqlConditionLink;
    }

    public static function isFromMethod(string $method): bool
    {
        return $method === 'from';
    }

    public static function getJoinMethods(): array
    {
        static $cachedJoinMethods = null;

        if ($cachedJoinMethods === null) {
            $cachedJoinMethods = array_values(array_filter(
                array_keys(self::METHOD_MAPPINGS),
                fn (string $method): bool => self::isJoinMethod($method),
            ));
        }

        return $cachedJoinMethods;
    }

    public static function getOnMethods(): array
    {
        static $cachedOnMethods = null;

        if ($cachedOnMethods === null) {
            $cachedOnMethods = array_values(array_filter(
                array_keys(self::METHOD_MAPPINGS),
                fn (string $method): bool => self::isOnMethod($method),
            ));
        }

        return $cachedOnMethods;
    }

    public static function isWhereMethod(string $method): bool
    {
        return self::getMapping($method)['clause'] === SqlClause::WHERE;
    }

    public static function isHavingMethod(string $method): bool
    {
        return self::getMapping($method)['clause'] === SqlClause::HAVING;
    }

    public static function isAndMethod(string $method): bool
    {
        $link = self::getLogicalLink($method);

        return $link !== null && $link->base() === SqlConditionLink::AND;
    }

    public static function isOrMethod(string $method): bool
    {
        $link = self::getLogicalLink($method);

        return $link !== null && $link->base() === SqlConditionLink::OR;
    }

    // ========================================
    // UTILITY METHODS
    // ========================================

    public static function getMethodsForOperator(SqlOperator $operator): array
    {
        return array_keys(array_filter(
            self::METHOD_MAPPINGS,
            fn (array $mapping): bool => $mapping['operator'] === $operator,
        ));
    }

    public static function getMethodsForClause(SqlClause $clause): array
    {
        return array_keys(array_filter(
            self::METHOD_MAPPINGS,
            fn (array $mapping): bool => $mapping['clause'] === $clause,
        ));
    }

    /**
     * Resolves the logical connector (AND/OR/XOR and NOT variants) for a condition method.
     * Initial JOIN links (ON / ON_NOT) normalize to AND / NOT when chained after the 1st condition.
     */
    public static function getConnector(string $method): SqlConditionLink
    {
        $link = self::getMapping($method)['link'] ?? null;

        if ($link instanceof SqlConditionLink) {
            return $link->asChained();
        }
        $negated = str_ends_with($method, 'Not');

        return match (true) {
            str_starts_with($method, 'or') => $negated ? SqlConditionLink::OR_NOT : SqlConditionLink::OR,
            str_starts_with($method, 'xor') => $negated ? SqlConditionLink::XOR_NOT : SqlConditionLink::XOR,
            default => $negated ? SqlConditionLink::NOT : SqlConditionLink::AND,
        };
    }

    public static function getAllMethods(): array
    {
        return array_keys(self::METHOD_MAPPINGS);
    }
}
