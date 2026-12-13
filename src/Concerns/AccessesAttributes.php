<?php

declare(strict_types=1);

namespace CN\PHTML\Concerns;

/**
 * Reading and removing the attributes of a TAG.
 */
trait AccessesAttributes
{
    /**
     * Every attribute the tag renders, in rendering order, with its value as
     * stored. Attributes written without a value, such as "disabled", are ''.
     *
     * @return array<string, string>
     */
    public function getAttributes(): array
    {
        $attributes = [];

        if ($this->classList !== []) {
            $attributes['class'] = implode(' ', $this->classList);
        }

        foreach (['id' => $this->getId(), 'name' => $this->getName()] as $name => $value) {
            // Empty ids and names are skipped, unless the parsed HTML had them.
            if ($value !== null && ($value !== '' || $this->isParsed())) {
                $attributes[$name] = $value;
            }
        }

        foreach ($this->parameters as $name => $value) {
            $value = $this->joinValue($value);
            $attributes[$name] = $name === 'style' ? $this->mergeStyle($value) : $value;
        }

        if (!isset($this->parameters['style']) && $this->styleAttributes !== []) {
            $attributes['style'] = $this->compileStyleDeclarations();
        }

        foreach (['data' => $this->parametersData, 'aria' => $this->parametersAria] as $prefix => $values) {
            foreach ($values as $name => $value) {
                $attributes["{$prefix}-{$name}"] = $this->joinValue($value);
            }
        }

        foreach ($this->parametersBoolean as $name => $value) {
            if ($value === true) {
                $attributes[$name] = '';
            }
        }

        return $attributes;
    }

    /** The value of an attribute as stored, or null if the tag does not have it. */
    public function getAttribute(string $name): ?string
    {
        return $this->getAttributes()[$name] ?? null;
    }

    public function hasAttribute(string $name): bool
    {
        return $this->getAttribute($name) !== null;
    }

    public function removeAttribute(string $name): self
    {
        unset($this->parameters[$name], $this->parametersBoolean[$name]);

        if ($name === 'class') {
            $this->classList = [];
        } elseif ($name === 'id') {
            $this->id = null;
        } elseif ($name === 'name') {
            $this->name = null;
        } elseif ($name === 'style') {
            $this->styleAttributes = [];
        } elseif (str_starts_with($name, 'data-')) {
            unset($this->parametersData[substr($name, 5)]);
        } elseif (str_starts_with($name, 'aria-')) {
            unset($this->parametersAria[substr($name, 5)]);
        }

        return $this;
    }

    public function hasClass(string $class): bool
    {
        return in_array($class, array_map('strval', $this->classList), true);
    }

    /**
     * @param string|array<string> $class Names, which may be separated by spaces.
     */
    public function removeClass(string|array $class): self
    {
        $removed = preg_split('/\s+/', implode(' ', (array) $class), -1, PREG_SPLIT_NO_EMPTY);
        $this->classList = array_values(array_diff($this->classList, $removed));

        return $this;
    }

    private function joinValue(mixed $value): string
    {
        return is_array($value) ? implode(' ', $value) : (string) $value;
    }

    private function compileStyleDeclarations(): string
    {
        $declarations = '';
        foreach ($this->styleAttributes as $property => $value) {
            $declarations .= "{$property}: {$value};";
        }

        return $declarations;
    }

    /**
     * Join the "style" attribute with the declarations set by setStyle(). The
     * latter come last, so they win in the CSS cascade.
     */
    private function mergeStyle(string $style): string
    {
        $declarations = $this->compileStyleDeclarations();

        if ($declarations === '') {
            return $style;
        }

        $style = rtrim($style);

        return (str_ends_with($style, ';') ? $style : "{$style};") . $declarations;
    }
}
