<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Standalone event tests using minimal Joomla doubles.
namespace Joomla\Event {
    if (PHP_SAPI !== 'cli') {
        http_response_code(403);
        exit(1);
    }
    interface SubscriberInterface { public static function getSubscribedEvents(): array; }
}
namespace Joomla\CMS\Plugin {
    class CMSPlugin
    {
        public function __construct(public object $app, public object $params) {}
        public function getApplication(): object { return $this->app; }
    }
}
namespace Joomla\CMS\Uri {
    class Uri
    {
        public static function root(bool $pathOnly): string { return '/cms'; }
    }
}
namespace Joomla\CMS\Event\Content {
    class ContentPrepareEvent
    {
        public function __construct(private string $context, private object $item) {}
        public function getItem(): object { return $this->item; }
        public function getContext(): string { return $this->context; }
    }
}
namespace {
    use BlackBrix\Plugin\Content\Blackbrixpdfviewer\Extension\Blackbrixpdfviewer;
    use Joomla\CMS\Event\Content\ContentPrepareEvent;

    define('_JEXEC', 1);
    require __DIR__ . '/../src/Extension/Blackbrixpdfviewer.php';
    require __DIR__ . '/../src/Extension/Renderer.php';

    $app = new class {
        public bool $site = true;
        public string $option = 'com_content';
        public string $view = 'article';
        public int $id = 42;
        public function isClient(string $name): bool { return $name === 'site' && $this->site; }
        public function getInput(): object { return $this; }
        public function getCmd(string $key): string { return $this->$key; }
        public function getInt(string $key): int { return $this->$key; }
    };
    $params = new class {
        public function get(string $key, mixed $default): mixed { return $default; }
    };
    $plugin = new Blackbrixpdfviewer($app, $params);
    $text = '<p>{pdf-viewer images/p.pdf}</p><p>{pdf-viewer-q images/l.pdf}</p>'
        . '<p>{pdf-link images/a.pdf}View{/pdf-link}</p>';
    $article = ['id' => 42, 'catid' => 3, 'title' => $text, 'introtext' => '',
        'fulltext' => $text, 'text' => $text, 'readmore_link' => 'index.php'];
    $count = 0;
    $test = function (string $context, array $fields, bool $expected) use ($plugin, &$count): void {
        $item = (object) $fields;
        $plugin->prepare(new ContentPrepareEvent($context, $item));
        if ($expected) {
            if (substr_count($item->text, '<iframe ') !== 2 || substr_count($item->text, '<a href=') !== 1) {
                throw new RuntimeException("Missing article output in $context");
            }
            $fields['text'] = $item->text;
        }
        if ((array) $item !== $fields) {
            throw new RuntimeException("Unexpected change in $context");
        }
        ++$count;
    };
    foreach (['article', 'featured', 'category', 'archive'] as $view) {
        $app->view = $view;
        $test('com_content.' . $view, $article, true);
        $test('com_content.' . $view, ['text' => $text], false);
    }
    $app->view = 'category';
    $test('com_content.category', ['id' => 3, 'description' => $text, 'text' => $text], false);
    $test('com_content.article', $article, false);
    $app->view = 'article';
    foreach (['mod_custom.content', 'com_contact.contact', 'com_content.form', 'com_finder.indexer', 'text'] as $context) {
        $test($context, $article, false);
    }
    $module = $article;
    unset($module['readmore_link']);
    $test('com_content.article', $module, false);
    $test('com_content.article', ['id' => 99] + $article, false);
    $test('com_content.article', ['text' => null] + $article, false);
    $app->option = 'com_other';
    $test('com_content.article', $article, false);
    $app->option = 'com_content';
    $app->site = false;
    $test('com_content.article', $article, false);
    echo "PASS: $count simulated content events\n";
}
