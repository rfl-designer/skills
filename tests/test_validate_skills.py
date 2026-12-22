import tempfile
import unittest
from pathlib import Path

from scripts.validate_skills import validate_package


class PackageValidationTest(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.root = Path(self.temp.name)
        self.skill = self.root / "skills" / "example" / "SKILL.md"
        self.skill.parent.mkdir(parents=True)
        self.skill.write_text("---\nname: example\ndescription: Run a task.\ndisable-model-invocation: false\n---\n# Task\n")

    def add(self, text):
        self.skill.write_text(self.skill.read_text() + text)

    def test_self_contained_install_with_optional_metadata_and_reference(self):
        ref = self.skill.parent / "references" / "with space.md"
        ref.parent.mkdir()
        ref.write_text("# Reference\n")
        self.add("[Guide](<references/with%20space.md>)\n")
        self.assertEqual(validate_package(self.root), [])

    def test_rejects_duplicate_yaml_fields(self):
        self.skill.write_text(self.skill.read_text().replace("name: example", "name: example\nname: other"))
        self.assertTrue(any("duplicated" in error for error in validate_package(self.root)))

    def test_rejects_string_invocation_boolean(self):
        self.skill.write_text(self.skill.read_text().replace("false", '"false"'))
        self.assertTrue(any("boolean" in error for error in validate_package(self.root)))

    def test_rejects_skill_hidden_from_model(self):
        self.skill.write_text(self.skill.read_text().replace("false", "true"))
        self.assertTrue(any("model-invocable" in error for error in validate_package(self.root)))

    def test_rejects_mismatched_name(self):
        self.skill.write_text(self.skill.read_text().replace("name: example", "name: other"))
        self.assertTrue(any("match directory" in error for error in validate_package(self.root)))

    def test_rejects_missing_reference(self):
        self.add("[Guide](references/missing.md)\n")
        self.assertTrue(any("missing reference" in error for error in validate_package(self.root)))

    def test_rejects_reference_that_breaks_individual_skill_install(self):
        (self.root / "README.md").write_text("# Package\n")
        self.add("[Guide](../../README.md)\n")
        self.assertTrue(any("non-portable" in error for error in validate_package(self.root)))

    def test_rejects_escape_even_when_external_file_exists(self):
        self.add("[Guide](../../../../etc/passwd)\n")
        self.assertTrue(any("escapes package" in error for error in validate_package(self.root)))

    def test_ignores_links_in_code_and_external_urls(self):
        self.add("```md\n[Example](not-a-file.md)\n```\n[Source](https://example.com/file.md)\n")
        self.assertEqual(validate_package(self.root), [])

    def test_detects_unclosed_example(self):
        self.add("```bash\ncommand\n")
        self.assertTrue(any("unclosed" in error for error in validate_package(self.root)))

    def test_rejects_non_mapping_frontmatter(self):
        self.skill.write_text("---\n- example\n---\nTask\n")
        self.assertTrue(any("mapping" in error for error in validate_package(self.root)))

    def test_detects_missing_skill_set(self):
        self.skill.unlink()
        self.assertIn("no skills found", validate_package(self.root))

    def add_plugin_skill(self, text):
        skill = self.root / "plugins" / "extra" / "skills" / "other" / "SKILL.md"
        skill.parent.mkdir(parents=True)
        skill.write_text(text)

    def test_validates_skills_of_other_plugins(self):
        self.add_plugin_skill("---\nname: wrong\ndescription: Run a task.\n---\n# Task\n")
        self.assertTrue(any("match directory" in error for error in validate_package(self.root)))

    def test_rejects_plugin_skill_reference_outside_its_directory(self):
        self.add_plugin_skill(
            "---\nname: other\ndescription: Run a task.\n---\n# Task\n"
            "[Guide](../../../../skills/example/SKILL.md)\n"
        )
        self.assertTrue(any("non-portable" in error for error in validate_package(self.root)))

    def test_laravel_boost_path_exposes_the_package_skills(self):
        root = Path(__file__).resolve().parents[1]
        self.assertEqual((root / "resources/boost/skills").resolve(), root / "skills")


if __name__ == "__main__":
    unittest.main()
