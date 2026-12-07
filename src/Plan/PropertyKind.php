<?php

declare(strict_types=1);

namespace Lying\VoMapper\Plan;

/**
 * Property mapping kinds.
 *
 * Determined once by the compiler at collection time; at runtime VoMapper only branches on the enum,
 * avoiding reflection, instanceof and string comparisons. Scalars are split into individual cases by
 * target type so runtime can cast natively without a method call.
 * Properties annotated with #[VoIgnore] produce no PropertyPlan and therefore have no corresponding case.
 */
enum PropertyKind
{
    /** Single scalar int (may be nullable). */
    case ScalarInt;

    /** Single scalar float (may be nullable). */
    case ScalarFloat;

    /** Single scalar string (may be nullable). */
    case ScalarString;

    /** Single scalar bool (may be nullable). */
    case ScalarBool;

    /** Scalar union type: e.g. int|string, int|float|null. */
    case ScalarUnion;

    /** Native array type; the array value is passed through unchanged. */
    case ArrayType;

    /** mixed / untyped property; any value is passed through unchanged. */
    case Mixed;

    /** Nested #[Vo] object. */
    case NestedVo;

    /** #[VoList]-annotated list of Vo objects. */
    case VoList;
}
