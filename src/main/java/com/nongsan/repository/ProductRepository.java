package com.nongsan.repository;

import com.nongsan.entity.Product;
import jakarta.persistence.LockModeType;
import org.springframework.data.domain.Page;
import org.springframework.data.domain.Pageable;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;
import org.springframework.stereotype.Repository;
import org.springframework.data.jpa.repository.Lock;

import java.math.BigDecimal;
import java.util.List;
import java.util.Optional;

@Repository
public interface ProductRepository extends JpaRepository<Product, Integer> {

    @Lock(LockModeType.PESSIMISTIC_WRITE)
    @Query("SELECT n FROM Product n WHERE n.maNS = :maNS")
    java.util.Optional<Product> findByIdForUpdate(@Param("maNS") Integer maNS);

    @Query(value = "SELECT n FROM Product n LEFT JOIN FETCH n.nongDan LEFT JOIN FETCH n.danhMuc " +
           "WHERE n.trangThaiDuyet = 1 AND n.soLuongTon > 0 " +
           "AND (:search IS NULL OR LOWER(n.tenNS) LIKE LOWER(CONCAT('%', :search, '%'))) " +
           "AND (:maDM IS NULL OR n.danhMuc.maDM = :maDM) " +
           "AND (:minGia IS NULL OR n.giaBan >= :minGia) " +
           "AND (:maxGia IS NULL OR n.giaBan <= :maxGia)",
           countQuery = "SELECT COUNT(n) FROM Product n WHERE n.trangThaiDuyet = 1 AND n.soLuongTon > 0 " +
           "AND (:search IS NULL OR LOWER(n.tenNS) LIKE LOWER(CONCAT('%', :search, '%'))) " +
           "AND (:maDM IS NULL OR n.danhMuc.maDM = :maDM) " +
           "AND (:minGia IS NULL OR n.giaBan >= :minGia) " +
           "AND (:maxGia IS NULL OR n.giaBan <= :maxGia)")
    Page<Product> findFilteredProducts(
            @Param("search") String search,
            @Param("maDM") Integer maDM,
            @Param("minGia") BigDecimal minGia,
            @Param("maxGia") BigDecimal maxGia,
            Pageable pageable
    );

    @Query("SELECT n FROM Product n LEFT JOIN FETCH n.nongDan LEFT JOIN FETCH n.danhMuc " +
           "WHERE n.trangThaiDuyet = 1 AND n.soLuongTon > 0 ORDER BY n.maNS DESC")
    List<Product> findTopApproved(Pageable pageable);

    @Query("SELECT n FROM Product n LEFT JOIN FETCH n.nongDan LEFT JOIN FETCH n.danhMuc " +
           "WHERE n.maNS IN :ids")
    List<Product> findAllByIdsWithNongDanAndDanhMuc(@Param("ids") List<Integer> ids);

    @Query("SELECT c.maNS FROM OrderItem c GROUP BY c.maNS ORDER BY SUM(c.soLuong) DESC")
    List<Integer> findTopBestSellerProductIds(Pageable pageable);

    List<Product> findByTrangThaiDuyet(Integer trangThaiDuyet);

    @Query("SELECT n FROM Product n LEFT JOIN FETCH n.nongDan LEFT JOIN FETCH n.danhMuc " +
           "WHERE n.trangThaiDuyet = :trangThaiDuyet")
    List<Product> findWithNongDanAndDanhMucByTrangThaiDuyet(
            @Param("trangThaiDuyet") Integer trangThaiDuyet);

    @Query("SELECT n FROM Product n LEFT JOIN FETCH n.nongDan LEFT JOIN FETCH n.danhMuc")
    List<Product> findAllWithNongDanAndDanhMuc();

    @Query("SELECT n FROM Product n LEFT JOIN FETCH n.nongDan LEFT JOIN FETCH n.danhMuc " +
           "WHERE n.maNS = :maNS")
    Optional<Product> findByIdWithNongDanAndDanhMuc(@Param("maNS") Integer maNS);

    long countByTrangThaiDuyet(Integer trangThaiDuyet);

    List<Product> findByNongDan_MaND(Integer maND);

    @Query("SELECT n FROM Product n LEFT JOIN FETCH n.nongDan LEFT JOIN FETCH n.danhMuc " +
           "WHERE n.nongDan.maND = :maND")
    List<Product> findByNongDanMaNDWithNongDanAndDanhMuc(@Param("maND") Integer maND);
}
