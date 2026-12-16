<script>
 import './editor-toolbar.css';
 let {context,actions,saveControls,builder=false,label}=$props();
</script>

<header class="care-editor-toolbar" class:builder-toolbar={builder} aria-label={label}>
 <div class="toolbar-context">{@render context()}</div>
 <div class="toolbar-actions">{@render actions()}</div>
 <div class="toolbar-save">{@render saveControls()}</div>
</header>
