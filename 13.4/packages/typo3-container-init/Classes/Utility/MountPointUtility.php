<?php

namespace Helmich\TYPO3ContainerInit\Utility;

use RuntimeException;

class MountPointUtility
{
	public static function isMountedAsVolume(string $path): bool
	{
		$mounts = file_get_contents('/proc/mounts');
		if ($mounts === false) {
			throw new RuntimeException("Failed to read /proc/mounts to check if path is mounted as a volume");
		}

		foreach (explode("\n", $mounts) as $line) {
			if (empty($line)) {
				continue;
			}
			[$filesystem, $mountPath] = explode(' ', $line, 3);

			if ($mountPath === "/") {
				continue;
			}

			if (isset($mountPath) && str_starts_with($path, $mountPath)) {
				return true;
			}
		}

		return false;
	}
}