..  _development-handlers:

==============
Field handlers
==============

Every kind of field has a handler. A handler implements
:php:`GeorgRinger\\RecordlistFilter\\Filter\\Handler\\FieldHandler` and is
tagged :yaml:`recordlist_filter.field_handler`, which happens automatically
through autoconfiguration.

:php:`supports()`
    Decides if the handler is responsible for a field of the schema. The first
    handler that supports a field wins, so handlers must exclude each other.

:php:`describe()`
    Describes the field for the editor. Return :php:`null` if the field cannot
    be filtered after all.

:php:`build()`
    Turns a rule into an expression. Pass all values as named parameters.
    Return :php:`null` to ignore the rule.

A handler never decides what a user may see. That is checked before, in
:php:`FieldAccess`.

..  _development-handlers-workspaces:

Handlers and workspaces
=======================

In a workspace the record list shows the version of a record instead of the
live record. The filter therefore uses the expression of :php:`build()` twice:
for the row of the record list, and for the version of a record in a
sub-select on the same table. Inside that sub-select the name of the table
means the version. An expression works in both places if it follows these
rules:

*   Refer to a column of the record without a table name, or with
    :php:`$table`.
*   Compare the UID of the record in an MM table with
    :php:`$table . '.uid'`. A version has MM rows of its own.
*   Records of another table that point to the record store the UID of the
    live record, also for a version. Compare them with
    :php:`WorkspaceOverlay::getLiveUid()`.
*   Restrict the records of another table with
    :php:`WorkspaceOverlay::buildRecordsRestriction()`. It leaves the records
    as the workspace has them, without those that are deleted there.

Both methods of
:php:`GeorgRinger\\RecordlistFilter\\Filter\\WorkspaceOverlay` return plain
SQL in the live workspace and for tables without versions, so a handler does
not have to tell the cases apart. :php:`ChildRecordsHandler` shows how they
are used.
