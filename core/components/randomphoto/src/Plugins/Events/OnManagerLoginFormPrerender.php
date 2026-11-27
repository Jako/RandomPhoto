<?php
/**
 * @package randomphoto
 * @subpackage plugin
 */

namespace TreehillStudio\RandomPhoto\Plugins\Events;

use MODX\Revolution\modChunk;
use TreehillStudio\RandomPhoto\Plugins\LoginPhoto;

class OnManagerLoginFormPrerender extends LoginPhoto
{
    /**
     * {@inheritDoc}
     * @return void
     */
    public function process()
    {
        // The demo photo has its own message, the message setting is only used for own photos
        $isDemo = ($this->getPhotoUrl() === '');
        $message = $isDemo ? '' : trim((string)$this->randomphoto->getOption('message'));
        if ($message === '') {
            $message = $this->modx->lexicon($isDemo ? 'randomphoto.demo_message' : 'randomphoto.default_message');
        }
        $message = $this->parseMessage(trim($this->modx->lexicon('randomphoto.photos') . ' ' . $message));

        $message = $this->safeHtml($message);

        // The message is hidden on small screens, like the background image of the login screen
        $this->modx->event->output(<<<HTML
<style>
    .randomphoto-message { display: none; }
    @media screen and (min-width: 48em) {
        .randomphoto-message {
            display: block;
            position: fixed;
            z-index: 1;
            top: 0;
            right: 0;
            writing-mode: vertical-rl;
            transform: rotate(180deg);
            padding: 1rem 0.35rem;
            font-size: 0.75rem;
            background: rgba(255, 255, 255, 0.7);
            border-radius: 0 3px 0 0;
        }
        html[dir=rtl] .randomphoto-message { right: auto; left: 0; border-radius: 3px 0 0 0; }
    }
</style>
<div class="randomphoto-message">{$message}</div>
HTML
        );
    }

    /**
     * Process the MODX tags in the message with the MODX parser. The result has to be filtered with safeHtml.
     *
     * @param string $message
     * @return string
     */
    private function parseMessage(string $message): string
    {
        /** @var modChunk $chunk */
        $chunk = $this->modx->newObject(modChunk::class);
        $chunk->setCacheable(false);
        $message = $chunk->process([
            'year' => date('Y'),
            'site_name' => htmlspecialchars($this->modx->getOption('site_name'), ENT_QUOTES, 'UTF-8'),
        ], $message);
        // Process the remaining tags, i.e. system settings, chunks and snippets
        $this->modx->getParser()->processElementTags('', $message, true, true, '[[', ']]', [], 10);

        return trim($message);
    }

    /**
     * Filter the HTML of the message. It is stricter than MODx.util.safeHtml of the MODX manager: the output only
     * contains escaped text and rebuilt allowed tags with allowed attributes. Links need a http, https or mailto URL.
     *
     * @param string $input
     * @return string
     */
    private function safeHtml(string $input): string
    {
        $allowedTags = ['a', 'br', 'i', 'em', 'b', 'strong'];

        $input = preg_replace('/<!--[\s\S]*?-->|<\?[\s\S]*?\?>/', '', $input);
        // Split into text and tags, quoted attribute values may contain >
        $parts = preg_split('/(<\/?[a-z][a-z0-9]*(?:"[^"]*"|\'[^\']*\'|[^"\'<>])*>)/i', $input, -1, PREG_SPLIT_DELIM_CAPTURE);

        $output = '';
        $open = [];
        foreach ($parts as $index => $part) {
            if ($index % 2 === 0) {
                $output .= htmlspecialchars($part, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
                continue;
            }
            preg_match('/^<(\/?)([a-z][a-z0-9]*)/i', $part, $match);
            $tag = strtolower($match[2]);
            if (!in_array($tag, $allowedTags, true)) {
                continue;
            }
            if ($match[1] === '/') {
                // Close the tag and all tags opened inside of it
                if (in_array($tag, $open, true)) {
                    do {
                        $closed = array_pop($open);
                        $output .= '</' . $closed . '>';
                    } while ($closed !== $tag);
                }
                continue;
            }
            $output .= '<' . $tag . $this->safeAttributes($tag, substr($part, strlen($match[0]), -1)) . '>';
            if ($tag !== 'br') {
                $open[] = $tag;
            }
        }
        // Unclosed tags would affect the rest of the login page
        while ($open) {
            $output .= '</' . array_pop($open) . '>';
        }

        return $output;
    }

    /**
     * Rebuild the allowed attributes of a tag.
     *
     * @param string $tag
     * @param string $source The attribute part of the tag
     * @return string
     */
    private function safeAttributes(string $tag, string $source): string
    {
        $allowed = ($tag === 'a') ? ['href', 'class', 'target', 'rel'] : ['class'];
        preg_match_all('/([^\s"\'<>\/=]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'<>]+)))?/', $source, $matches, PREG_SET_ORDER);

        $attributes = [];
        foreach ($matches as $match) {
            $name = strtolower($match[1]);
            if (!in_array($name, $allowed, true) || isset($attributes[$name])) {
                continue;
            }
            $value = html_entity_decode(($match[2] ?? '') . ($match[3] ?? '') . ($match[4] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($name === 'href' && !preg_match('/^(https?:|mailto:)/i', $value)) {
                continue;
            }
            $attributes[$name] = $value;
        }
        // A new window must not get access to the login page
        if (isset($attributes['target'])) {
            $attributes['rel'] = 'noopener noreferrer';
        }

        $output = '';
        foreach ($attributes as $name => $value) {
            $output .= ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
        }

        return $output;
    }
}
