{*
This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program; if not, write to the Free Software
Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA
*}
{*
"Shop for Someone Else": a link to everyone in $shoppees. The person whose
list is open ($shopfor) is shown in bold instead of as a link.
Included by home.tpl and shop.tpl.
*}
<div class="card mb-3">
	<h4 class="card-header">Shop for Someone Else</h4>
	<div class="card-body text-center">
		{foreach from=$shoppees item=row}
			{if $row.userid == $shopfor}<b class="text-nowrap">{$row.fullname|escape:'htmlall'}</b>{else}<a class="text-nowrap" href="shop.php?shopfor={$row.userid}">{$row.fullname|escape:'htmlall'}</a>{/if}{if !$row@last} | {/if}
		{foreachelse}
			<span class="text-body-secondary">There's nobody on your list to shop for yet.</span>
		{/foreach}
	</div> <!-- card body -->
</div> <!-- card -->
