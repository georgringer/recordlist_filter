..  _record-filters:

==============
Record filters
==============

The record list gets a :guilabel:`Filter` button for every table. In the
filter you combine rules with `and` and `or`, nest groups and negate them. The
input fits the field, and relations can be searched like any other field.

See :ref:`usage` for how to use the filter.

..  toctree::
    :titlesonly:

    FieldTypes/Index

..  _record-filters-workspaces:

Workspaces
==========

The filter finds the records as the record list shows them. In the live
workspace these are the live records: versions and new records of a workspace
have no effect there.

In a workspace a rule is checked against the version of a record:

*   A changed record is found by the values and relations it has in the
    workspace.
*   A new record is found, and so is a record that was moved to the page. A
    record that was moved away is not listed on its old page.
*   A record that is deleted in the workspace stays in the record list, marked
    as deleted. It is found by the values it had when it was deleted.
*   Inline records and files are counted as the workspace has them: with
    those added there, without those deleted there.

The records offered as the value of a relation are those of the workspace,
with the title they have there. Records of other workspaces are never offered.

..  _record-filters-limits:

Limits
======

*   A rule looks at one field of one table.
*   The filter compares the stored values. It does not resolve inherited
    values: a frontend user in a subgroup is not found by "is in this group".
*   A relation counts as long as it is stored. TYPO3 keeps the relation to a
    record that was deleted, live as well as in a workspace, and only leaves
    it out in the record form. :guilabel:`is empty`, :guilabel:`is not empty`
    and the count operators still see it. Inline records and files are not
    affected, they are checked against the records that exist.
*   The filter in the record list works on the page you are on. To search the
    whole page tree, use the :ref:`query module <query-module>`.
