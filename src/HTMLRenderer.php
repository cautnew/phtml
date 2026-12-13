<?php

namespace CN\PHTML;

use CN\PHTML\Core\PRE;
use CN\PHTML\Core\TAG;
use CN\PHTML\Core\TEXTAREA;

class HTMLRenderer
{
    public function __construct(private TAG $rootTag)
    {
        $this->rootTag = $rootTag;
    }

    private function renderProp(string $prop, string $value): string
    {
        if ($this->rootTag->isParsed()) {
            $value = Escaper::attribute($value);
        }

        return " {$prop}=\"{$value}\"";
    }

    protected function renderStartTag(): string
    {
        $html = $this->renderAppendBeforeList();
        $html .= "<{$this->rootTag->getTagType()}";

        return $html;
    }

    protected function renderCloseTag(): string
    {
        if (!$this->rootTag->isAllowContent()) {
            return " />";
        }

        return "</{$this->rootTag->getTagType()}>";
    }

    protected function renderTagAttributes(): string
    {
        $booleans = $this->rootTag->getBooleanAttributes();
        $html = '';

        foreach ($this->rootTag->getAttributes() as $name => $value) {
            // Boolean attributes are written without a value.
            $html .= ($booleans[$name] ?? false) === true ? " {$name}" : $this->renderProp($name, $value);
        }

        return $html;
    }

    protected function renderAppendBeforeList(): string
    {
        $html = "";
        if (!empty($this->rootTag->getAppendBeforeList())) {
            foreach ($this->rootTag->getAppendBeforeList() as $element) {
                $html .= $element;
            }
        }

        return $html;
    }
    
    protected function renderAppendAfterList(): string
    {
        $html = "";
        if (!empty($this->rootTag->getAppendAfterList())) {
            foreach ($this->rootTag->getAppendAfterList() as $element) {
                $html .= $element;
            }
        }

        return $html;
    }

    protected function renderAppendList(): string
    {
        $html = "";
        foreach ($this->rootTag->getAppendList() as $element) {
            $html .= $element;
        }

        return $html;
    }

    /**
     * The HTML parser ignores a line break right after <pre> and <textarea>, so
     * parsed content that starts with one needs it doubled. SVG and MathML
     * elements with those names are plain TAG objects and are not affected.
     */
    private function needsExtraLineBreak(string $content): bool
    {
        return $this->rootTag->isParsed()
            && str_starts_with($content, "\n")
            && ($this->rootTag instanceof PRE || $this->rootTag instanceof TEXTAREA);
    }

    public function compile(): string
    {
        $html = $this->renderStartTag();
        $html .= $this->renderTagAttributes();

        if ($this->rootTag->isAllowContent()) {
            $content = $this->renderAppendList();
            $html .= ">";
            $html .= $this->needsExtraLineBreak($content) ? "\n{$content}" : $content;
        }

        $html .= $this->renderCloseTag();
        $html .= $this->renderAppendAfterList();

        return $html;
    }

    public static function render(TAG $tag): string
    {
        $renderer = new self($tag);
        return $renderer->compile();
    }
}
