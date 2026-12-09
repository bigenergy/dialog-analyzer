<?php

namespace App\Analysis;

use App\Analysis\Contracts\Detector;
use App\Analysis\Exceptions\UnknownDetectorException;
use LogicException;

/**
 * Реестр доступных детекторов. Наполняется из config/analysis.php в AnalysisServiceProvider.
 */
final class DetectorRegistry
{
    /** @var array<string, Detector> */
    private array $detectors = [];

    /**
     * @param  iterable<Detector>  $detectors
     */
    public function __construct(iterable $detectors = [])
    {
        foreach ($detectors as $detector) {
            $this->register($detector);
        }
    }

    public function register(Detector $detector): void
    {
        $key = $detector->key();

        if (isset($this->detectors[$key])) {
            throw new LogicException("Детектор с ключом «{$key}» уже зарегистрирован.");
        }

        $this->detectors[$key] = $detector;
    }

    public function has(string $key): bool
    {
        return isset($this->detectors[$key]);
    }

    /**
     * @throws UnknownDetectorException
     */
    public function get(string $key): Detector
    {
        return $this->detectors[$key] ?? throw UnknownDetectorException::forKey($key);
    }

    /** @return array<string, Detector> */
    public function all(): array
    {
        return $this->detectors;
    }

    /**
     * Описание детекторов для интерфейса: название, описание и схема параметров.
     *
     * @return list<array<string, mixed>>
     */
    public function describe(): array
    {
        return array_values(array_map(fn (Detector $d) => [
            'key' => $d->key(),
            'name' => $d->name(),
            'description' => $d->description(),
            'parameters' => array_map(fn (ParamDefinition $p) => $p->toArray(), $d->parameters()),
        ], $this->detectors));
    }
}
