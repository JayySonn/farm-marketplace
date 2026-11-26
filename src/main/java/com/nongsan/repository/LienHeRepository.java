package com.nongsan.repository;

import com.nongsan.entity.LienHe;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public interface LienHeRepository extends JpaRepository<LienHe, Integer> {
    List<LienHe> findAllByOrderByNgayGuiDesc();

    long countByTrangThai(Integer trangThai);
}
