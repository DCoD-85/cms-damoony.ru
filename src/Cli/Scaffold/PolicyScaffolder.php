<?php

declare(strict_types=1);

namespace Damoony\Cli\Scaffold;

use Damoony\Core\Files\Fs;
use Damoony\Core\Files\Paths;

final class PolicyScaffolder
{
    public function __construct(private readonly Paths $paths)
    {
    }

    /** @return list<string> */
    public function scaffold(string $folder, string $alias, string $namespace): array
    {
        $dir = $this->paths->algoritm($folder, $alias) . '/lang/policy';
        Fs::mkdir($dir);
        Fs::mkdir($dir . '/accept');
        Fs::mkdir($dir . '/ajax');

        $created = [];
        $created[] = $this->write($dir . '/algoritm_lang_policy.php', $this->page($namespace));
        $created[] = $this->write($dir . '/algoritm_lang_policy.rules.json', $this->rules());
        $created[] = $this->write($dir . '/algoritm_lang_policy.editor.json', "[]\n");
        $created[] = $this->write($dir . '/accept/algoritm_lang_policy_accept.php', $this->accept($namespace));
        $created[] = $this->write($dir . '/accept/algoritm_lang_policy_accept.rules.json', $this->noRoutes());
        $created[] = $this->write($dir . '/accept/algoritm_lang_policy_accept.editor.json', "[]\n");
        $created[] = $this->write($dir . '/ajax/algoritm_lang_policy_ajax.php', $this->ajax($namespace));
        $created[] = $this->write($dir . '/ajax/algoritm_lang_policy_ajax.rules.json', $this->noRoutes());
        $created[] = $this->write($dir . '/ajax/algoritm_lang_policy_ajax.editor.json', "[]\n");

        return $created;
    }

    private function page(string $namespace): string
    {
        return "<?php\n\n"
            . "declare(strict_types=1);\n\n"
            . "namespace {$namespace};\n\n"
            . "use Damoony\\Core\\Http\\Response;\n"
            . "use Damoony\\UI\\Builder;\n"
            . "use Damoony\\UI\\Node;\n"
            . "use Damoony\\UI\\Page\\Page;\n\n"
            . "final class algoritm_lang_policy extends Page\n"
            . "{\n"
            . "    protected array \$ajaxBlocks = ['top', 'center'];\n\n"
            . "    protected function content(): Node|Response|null\n"
            . "    {\n"
            . "        \$content = Builder::div('page-content');\n"
            . "        \$content->append(Builder::h(1)->content(\$this->context->lang('policy.title')));\n\n"
            . "        foreach (['intro', 'cookies', 'data', 'rights'] as \$section) {\n"
            . "            \$content->append(Builder::h(2)->content(\$this->context->lang('policy.' . \$section . '.title')));\n"
            . "            \$content->append(Builder::p()->content(\$this->context->lang('policy.' . \$section . '.text')));\n"
            . "        }\n\n"
            . "        if ((\$_COOKIE['damoony_policy'] ?? '') !== 'accepted') {\n"
            . "            \$lang = \$this->context->domain->language;\n"
            . "            \$form = Builder::form();\n"
            . "            \$form->wrapper()->attrs()->classAdd('policy-accept-form');\n"
            . "            \$form->attrs()->add('action', '/' . \$lang . '/policy/accept');\n"
            . "            \$form->attrs()->add('method', 'POST');\n"
            . "            \$form->append(Builder::button(\$this->context->lang('policy.accept'), 'submit'));\n"
            . "            \$content->append(\$form);\n"
            . "        }\n\n"
            . "        return \$content;\n"
            . "    }\n"
            . "}\n";
    }

    private function accept(string $namespace): string
    {
        return "<?php\n\n"
            . "declare(strict_types=1);\n\n"
            . "namespace {$namespace};\n\n"
            . "use Damoony\\Core\\Http\\Response;\n"
            . "use Damoony\\UI\\Node;\n"
            . "use Damoony\\UI\\Page\\Page;\n\n"
            . "final class algoritm_lang_policy_accept extends Page\n"
            . "{\n"
            . "    protected array \$ajaxBlocks = ['top', 'center'];\n\n"
            . "    protected function content(): Node|Response|null\n"
            . "    {\n"
            . "        if (!\$this->isPost()) {\n"
            . "            return Response::notFound();\n"
            . "        }\n"
            . "        \$this->setPolicyCookie();\n"
            . "        \$lang = \$this->context->domain->language;\n\n"
            . "        return Response::redirect('/' . \$lang . '/policy/', 302);\n"
            . "    }\n\n"
            . "    private function setPolicyCookie(): void\n"
            . "    {\n"
            . "        if (headers_sent()) {\n"
            . "            return;\n"
            . "        }\n"
            . "        setcookie('damoony_policy', 'accepted', [\n"
            . "            'expires' => time() + 86400 * 365,\n"
            . "            'path' => '/',\n"
            . "            'secure' => (\$_SERVER['HTTPS'] ?? '') === 'on',\n"
            . "            'httponly' => false,\n"
            . "            'samesite' => 'Lax',\n"
            . "        ]);\n"
            . "    }\n"
            . "}\n";
    }

    private function ajax(string $namespace): string
    {
        return "<?php\n\n"
            . "declare(strict_types=1);\n\n"
            . "namespace {$namespace};\n\n"
            . "use Damoony\\Core\\Http\\Response;\n"
            . "use Damoony\\UI\\Node;\n"
            . "use Damoony\\UI\\Page\\Page;\n\n"
            . "final class algoritm_lang_policy_ajax extends Page\n"
            . "{\n"
            . "    protected array \$ajaxBlocks = ['top', 'center'];\n\n"
            . "    protected function content(): Node|Response|null\n"
            . "    {\n"
            . "        if (!\$this->isPost()) {\n"
            . "            return Response::notFound();\n"
            . "        }\n"
            . "        if (!headers_sent()) {\n"
            . "            setcookie('damoony_policy', 'accepted', [\n"
            . "                'expires' => time() + 86400 * 365,\n"
            . "                'path' => '/',\n"
            . "                'secure' => (\$_SERVER['HTTPS'] ?? '') === 'on',\n"
            . "                'httponly' => false,\n"
            . "                'samesite' => 'Lax',\n"
            . "            ]);\n"
            . "        }\n\n"
            . "        return Response::json(['ok' => true, 'cookie_set' => true]);\n"
            . "    }\n"
            . "}\n";
    }

    private function rules(): string
    {
        return "{\n    \"available\": {\n        \"accept\": \"^accept$\",\n        \"ajax\": \"^ajax$\"\n    },\n    \"auth\": false\n}\n";
    }

    private function noRoutes(): string
    {
        return "{\n    \"available\": [],\n    \"auth\": false\n}\n";
    }

    private function write(string $path, string $content): string
    {
        Fs::writeAtomic($path, $content);

        return $path;
    }
}
