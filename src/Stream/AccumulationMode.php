<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Stream;

enum AccumulationMode
{
    /** Each event carries a new piece of text (RAGFlow 1.0 chat). */
    case Incremental;
    /** Each event carries the whole answer so far (RAGFlow 0.x). */
    case Cumulative;
    /** Detected on the second non-empty piece. */
    case Auto;
}
