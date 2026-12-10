..  _query-module:

============
Query module
============

The module :guilabel:`System > Database > Query records` searches one table on
every page of the page tree. It is meant for administrators and changes
nothing.

..  _query-module-advanced-query:

Alternative to Advanced query
=============================

The system extension :php:`lowlevel` has a similar module, :guilabel:`Advanced
query`. The query module of this extension is an alternative to it. It uses
the editor of the record list filter. Every field type and every relation that
the filter supports can be queried here as well, see
:ref:`supported-fields`.

..  _query-module-usage:

What you can do
===============

#.  Choose a table.
#.  Describe the records with rules and groups, as in the record list.
#.  Choose the columns of the result.
#.  Page through the result or download it as CSV.

The UID, the page ID and the title are always part of the result. The query is
stored in the URL, so you can share it as a link.

..  _query-module-limits:

Limits
======

*   The module searches live records. Deleted records and workspace versions
    are not part of the result. It is only available in the live workspace.
*   The CSV export contains at most 50,000 rows.
