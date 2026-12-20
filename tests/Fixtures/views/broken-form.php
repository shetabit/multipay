<?php
/**
 * A redirection form view that fails after it has written a part of the form.
 */
?>
<form action="<?php echo $action; ?>">
<?php throw new Exception('The view is broken.'); ?>
