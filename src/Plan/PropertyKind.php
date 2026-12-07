<?php

declare(strict_types=1);

namespace Lying\VoMapper\Plan;

/**
 * Property mapping kinds.
 *
 * Determined once by the compiler at collection time. Integer constants are used so the runtime
 * switch compares plain integers instead of enum instances. Class constants from another file are
 * not folded at compile time, so the switch is still evaluated case by case, not as a jump table.
 * Scalars are split into individual cases by target type so runtime can cast natively without a
 * method call. Properties annotated with #[VoIgnore] produce no PropertyPlan and therefore have no
 * corresponding case.
 */
class PropertyKind
{
    /** Single scalar int (may be nullable). */
    public const ScalarInt = 1;

    /** Single scalar float (may be nullable). */
    public const ScalarFloat = 2;

    /** Single scalar string (may be nullable). */
    public const ScalarString = 3;

    /** Single scalar bool (may be nullable). */
    public const ScalarBool = 4;

    /** Scalar union type: e.g. int|string, int|float|null. */
    public const ScalarUnion = 5;

    /** Native array type; the array value is passed through unchanged. */
    public const ArrayType = 6;

    /** mixed / untyped property; any value is passed through unchanged. */
    public const Mixed = 7;

    /** Nested #[Vo] object. */
    public const NestedVo = 8;

    /** #[VoList]-annotated list of Vo objects. */
    public const VoList = 9;
}
