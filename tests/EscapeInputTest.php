<?php

declare(strict_types=1);

namespace Parisek\Twig\Tests;

use Parisek\Twig\TypographyExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Markup;

/**
 * The `escape_input` option, through a real Twig environment: the escaping is
 * a compile-time decision, so a direct `applyTypography()` call cannot show it.
 */
final class EscapeInputTest extends TestCase
{
    private const INJECTION = '<img src=x onerror=alert(1)> T';

    /**
     * Twig keys a compiled template class by the template name and source, not by
     * extension options. The name carries the options, so that one test never
     * runs the class another one compiled.
     */
    private function render(string $template, mixed $value, bool $escapeInput, string|false $autoescape): string
    {
        $name = json_encode([$template, $escapeInput, $autoescape], JSON_THROW_ON_ERROR);
        $twig = new Environment(new ArrayLoader([$name => $template]), ['autoescape' => $autoescape]);
        $twig->addExtension(new TypographyExtension('', static fn(): string => 'cs_CZ', $escapeInput));

        return $twig->render($name, ['v' => $value]);
    }

    /** @return iterable<string, array{string|false}> */
    public static function autoescapeModes(): iterable
    {
        yield 'autoescape html' => ['html'];
        yield 'autoescape off' => [false];
    }

    #[Test]
    #[DataProvider('autoescapeModes')]
    public function plain_text_is_escaped(string|false $autoescape): void
    {
        self::assertSame(
            '&lt;img src=x onerror=alert(1)&gt; T',
            $this->render('{{ v|typography }}', self::INJECTION, true, $autoescape),
        );
    }

    #[Test]
    #[DataProvider('autoescapeModes')]
    public function false_leaves_markup_alone(string|false $autoescape): void
    {
        self::assertSame(
            '<img src="x" onerror="alert(1)"> T',
            $this->render('{{ v|typography }}', self::INJECTION, false, $autoescape),
        );
    }

    /** @return iterable<string, array{string, mixed, string|false}> */
    public static function htmlValues(): iterable
    {
        foreach (self::autoescapeModes() as $mode => [$autoescape]) {
            yield "raw, $mode" => ['{{ v|raw|typography }}', '<b>a</b>', $autoescape];
            yield "Markup object, $mode" => ['{{ v|typography }}', new Markup('<b>a</b>', 'UTF-8'), $autoescape];
            yield "literal, $mode" => ['{{ "<b>a</b>"|typography }}', null, $autoescape];
        }
    }

    #[Test]
    #[DataProvider('htmlValues')]
    public function a_value_marked_as_html_keeps_its_markup(string $template, mixed $value, string|false $autoescape): void
    {
        self::assertSame('<b>a</b>', $this->render($template, $value, true, $autoescape));
    }

    #[Test]
    public function the_default_escapes(): void
    {
        $twig = new Environment(new ArrayLoader(['default' => '{{ v|typography }}']));
        $twig->addExtension(new TypographyExtension());

        self::assertStringNotContainsString('<img', $twig->render('default', ['v' => self::INJECTION]));
    }

    #[Test]
    public function escaped_quotes_are_still_typeset(): void
    {
        self::assertSame(
            'Řekl „ahoj“, 5 &lt; 6',
            $this->render('{{ v|typography }}', 'Řekl "ahoj", 5 < 6', true, 'html'),
        );
    }

    #[Test]
    public function an_empty_field_prints_nothing(): void
    {
        self::assertSame('', $this->render('{{ v|typography }}', null, true, 'html'));
    }

    #[Test]
    public function per_call_arguments_still_apply(): void
    {
        self::assertSame(
            '"a"',
            $this->render('{{ v|typography({set_smart_quotes: false}) }}', '"a"', true, 'html'),
        );
    }
}
