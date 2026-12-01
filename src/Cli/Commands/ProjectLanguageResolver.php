<?php

declare(strict_types=1);

namespace Damoony\Cli\Commands;

use Damoony\Core\Assembly\AssemblyManifest;
use Damoony\Core\Files\Paths;
use RuntimeException;

/**
 * Языки проекта/алиаса при сборке из assembly: парсинг, порядок, проверка i18n.
 */
final class ProjectLanguageResolver
{
    private const LANG_RE = '/^[a-z]{2}$/';

    public function __construct(private readonly Paths $paths)
    {
    }

    /**
     * @return array{0: list<string>, 1: string, 2: list<string>}
     */
    public function resolve(AssemblyManifest $manifest, string $langsArg, string $defaultArg, string $alias): array
    {
        if ($langsArg !== '') {
            $projectLangs = $this->parseLangs($langsArg);
            $defaultLang = $defaultArg !== '' ? $defaultArg : $manifest->defaultLang();
            if (!in_array($defaultLang, $projectLangs, true)) {
                $defaultLang = $projectLangs[0];
            }

            $ordered = $this->defaultFirst($projectLangs, $defaultLang);

            return [$ordered, $defaultLang, $ordered];
        }

        $projectLangs = $manifest->projectLangs();

        if ($defaultArg !== '' && !in_array($defaultArg, $projectLangs, true)) {
            throw new RuntimeException('--default-lang не входит в языки проекта: ' . $defaultArg);
        }

        $defaultLang = $defaultArg !== '' ? $defaultArg : $manifest->defaultLang();
        $projectLangs = $this->defaultFirst($projectLangs, $defaultLang);
        $aliasLangs = $manifest->aliasLangs($alias);

        if ($defaultArg !== '' && !in_array($defaultLang, $aliasLangs, true)) {
            throw new RuntimeException('--default-lang не входит в языки алиаса ' . $alias . ': ' . $defaultLang);
        }
        if (in_array($defaultLang, $aliasLangs, true)) {
            $aliasLangs = $this->defaultFirst($aliasLangs, $defaultLang);
        }

        return [$projectLangs, $defaultLang, $aliasLangs];
    }

    /**
     * @return list<string>
     */
    public function aliasLangsFor(AssemblyManifest $manifest, string $alias, string $defaultLang): array
    {
        $langs = $manifest->aliasLangs($alias);

        return in_array($defaultLang, $langs, true) ? $this->defaultFirst($langs, $defaultLang) : $langs;
    }

    /**
     * @param list<string> $projectLangs
     */
    public function assertI18n(string $assembly, array $projectLangs, AssemblyManifest $manifest, string $langsArg): void
    {
        if (!$manifest->hasLangs() && $langsArg === '') {
            return;
        }

        $dir = $this->paths->root() . '/stubs/assemblies/' . $assembly . '/app/.i18nglobal';
        $missing = [];
        foreach ($projectLangs as $lang) {
            if (!is_file($dir . '/' . $lang . '.json')) {
                $missing[] = '.i18nglobal/' . $lang . '.json';
            }
        }

        if ($missing !== []) {
            throw new RuntimeException('В сборке ' . $assembly . ' нет переводов: ' . implode(', ', $missing));
        }
    }

    /**
     * @return list<string>
     */
    private function parseLangs(string $langsArg): array
    {
        $langs = [];
        foreach (explode(',', $langsArg) as $raw) {
            $lang = trim($raw);
            if ($lang === '') {
                continue;
            }
            if (preg_match(self::LANG_RE, $lang) !== 1) {
                throw new RuntimeException('--langs: язык — две строчные буквы, например ru');
            }
            if (in_array($lang, $langs, true)) {
                throw new RuntimeException('--langs: язык повторяется — ' . $lang);
            }
            $langs[] = $lang;
        }

        if ($langs === []) {
            throw new RuntimeException('--langs: нужен хотя бы один язык');
        }

        return $langs;
    }

    /**
     * @param list<string> $langs
     *
     * @return list<string>
     */
    private function defaultFirst(array $langs, string $defaultLang): array
    {
        $ordered = [$defaultLang];
        foreach ($langs as $lang) {
            if ($lang !== $defaultLang) {
                $ordered[] = $lang;
            }
        }

        return $ordered;
    }
}
