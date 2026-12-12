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
        $html = $this->renderClasslist();
        $html .= $this->renderId();
        $html .= $this->renderName();
        $html .= $this->renderParameters();
        $html .= $this->renderStyleAttributes();
        $html .= $this->renderDataParameters();
        $html .= $this->renderAriaParameters();
        $html .= $this->renderBooleanParameters();

        return $html;
    }
    
    private function renderClasslist(): ?string
    {
        if (!empty($this->rootTag->getClassList())) {
            return $this->renderProp('class', join(' ', $this->rootTag->getClassList()));
        }

        return null;
    }

    /** Empty ids and names are skipped, unless the parsed HTML had them. */
    private function isWritten(?string $value): bool
    {
        return $value !== null && ($value !== '' || $this->rootTag->isParsed());
    }

    private function renderId(): ?string
    {
        $id = $this->rootTag->getId();

        return $this->isWritten($id) ? $this->renderProp('id', $id) : null;
    }

    private function renderName(): ?string
    {
        $name = $this->rootTag->getName();

        return $this->isWritten($name) ? $this->renderProp('name', $name) : null;
    }

    private function renderParameters(): ?string
    {
        $html = "";
        foreach ($this->rootTag->getParameters() as $parameter => $value) {
            if (is_array($value)) {
                $value = join(' ', $value);
            }

            if ($parameter === 'style') {
                $value = $this->mergeStyle($value);
            }

            $html .= $this->renderProp($parameter, $value);
        }

        return ($html !== "") ? $html : null;
    }

    private function renderStyleAttributes(): ?string
    {
        if (isset($this->rootTag->getParameters()['style'])) {
            return null; // Already rendered, merged, by renderParameters().
        }

        $declarations = $this->compileStyleDeclarations();

        return ($declarations !== "") ? $this->renderProp('style', $declarations) : null;
    }

    private function compileStyleDeclarations(): string
    {
        $declarations = "";
        foreach ($this->rootTag->getStyleAttributes() as $property => $value) {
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

        if ($declarations === "") {
            return $style;
        }

        $style = rtrim($style);

        return (str_ends_with($style, ';') ? $style : "{$style};") . $declarations;
    }

    private function renderDataParameters(): ?string
    {
        $html = "";
        foreach ($this->rootTag->getDataAttributes() as $parameter => $value) {
            $html .= $this->renderProp("data-{$parameter}", $value);
        }

        return ($html !== "") ? $html : null;
    }

    private function renderAriaParameters(): ?string
    {
        $html = "";
        foreach ($this->rootTag->getAriaAttributes() as $parameter => $value) {
            $html .= $this->renderProp("aria-{$parameter}", $value);
        }

        return ($html !== "") ? $html : null;
    }

    private function renderBooleanParameters(): ?string
    {
        $html = "";
        foreach ($this->rootTag->getBooleanAttributes() as $parameter => $value) {
            if ($value !== true) {
                continue;
            }

            $html .= " {$parameter}";
        }

        return ($html !== "") ? $html : null;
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
